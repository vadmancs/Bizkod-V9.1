<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\ComplaintReason;
use App\Enums\UserRole;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Services\Booking\CheckCode;
use App\Services\Booking\DisputeService;
use App\Services\Booking\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsMarketplace;
use Tests\TestCase;

/**
 * The booking and payment flow from the team's process document.
 * Example amounts: a €60 tour + 10% service fee = the tourist pays €66.
 */
class BookingFlowTest extends TestCase
{
    use BuildsMarketplace, RefreshDatabase;

    // ───────── Demo scenario 1: a normal tour ─────────

    public function test_normal_tour_pay_check_in_check_out_and_automatic_payout(): void
    {
        $guide = $this->guide();
        $tourist = User::factory()->create();
        $tour = $this->tour($guide, attributes: ['price_cents' => 6000]);
        $form = ['people' => 2, 'date' => now()->addDays(3)->toDateString(), 'time' => '10:00'];

        // The full price is shown before paying.
        $this->actingAs($tourist)->get("/tours/{$tour->id}/checkout?".http_build_query($form))
            ->assertOk()->assertSee('€60')->assertSee('€6')->assertSee('€66');

        // Paying books at once – the guide does not have to accept.
        $this->actingAs($tourist)->post("/tours/{$tour->id}/bookings", $form)->assertSessionHasNoErrors();
        $booking = Booking::sole();
        $this->assertSame(BookingStatus::Booked, $booking->status);
        $this->assertSame([6000, 600, 6600], [$booking->price_cents, $booking->service_fee_cents, $booking->total_cents]);
        $this->assertSame('held', $booking->payment->status);

        // Check-in is not possible days before the tour.
        $code = fn (string $purpose) => app(CheckCode::class)->current($booking, $purpose);
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/check-in", ['code' => $code('checkin')])->assertSessionHasErrors('booking');

        // On the day: a wrong code fails, the guide's current code starts the tour.
        $this->travelTo($booking->starts_at->copy()->subMinutes(5));
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/check-in", ['code' => '000000'])->assertSessionHasErrors('booking');
        $this->actingAs($guide)->getJson("/guide/bookings/{$booking->id}/code")->assertOk()->assertJsonPath('code', $code('checkin'));
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/check-in", ['code' => $code('checkin')])->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::InProgress, $booking->fresh()->status);

        // The check-in code cannot be reused to check out.
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/check-out", ['code' => $code('checkin')])->assertSessionHasErrors('booking');

        $this->travelTo($booking->ends_at);
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/check-out", ['code' => $code('checkout')])->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Finished, $booking->fresh()->status);

        // Nothing is paid during the 2-hour complaint window…
        $this->afterSeconds(3600);
        $this->assertSame(BookingStatus::Finished, $booking->fresh()->status);

        // …then the guide gets the full tour price and the platform keeps the fee.
        $this->afterSeconds(3700);
        $booking->refresh();
        $this->assertSame(BookingStatus::PaidOut, $booking->status);
        $this->assertSame([0, 6000, 600], [$booking->payment->refunded_cents, $booking->payment->transferred_cents, $booking->payment->platformCents()]);
    }

    // ───────── Demo scenario 2: the guide does not come ─────────

    public function test_tourist_is_refunded_automatically_when_the_guide_does_not_show_up(): void
    {
        $booking = $this->booking();

        $this->travelTo($booking->starts_at->copy()->subMinutes(5));
        app(TripService::class)->arrive($booking, $booking->tourist, $booking->meeting_lat, $booking->meeting_lng);

        // Check-in closes 30 minutes after the start.
        $this->travelTo($booking->starts_at->copy()->addMinutes(29));
        $this->afterSeconds(0);
        $this->assertSame(BookingStatus::Booked, $booking->fresh()->status);

        $this->afterSeconds(120);
        $booking->refresh();
        $this->assertSame(BookingStatus::Refunded, $booking->status);
        $this->assertSame($booking->total_cents, $booking->payment->refunded_cents); // service fee included
        $this->assertSame(0, $booking->payment->transferred_cents);
    }

    public function test_a_guide_who_pressed_arrived_far_away_has_not_proved_anything(): void
    {
        $booking = $this->booking();

        $this->travelTo($booking->starts_at->copy()->subMinutes(5));
        app(TripService::class)->arrive($booking, $booking->tour->guide, $booking->meeting_lat + 0.02, $booking->meeting_lng); // about 2 km away
        app(TripService::class)->arrive($booking, $booking->tourist, $booking->meeting_lat, $booking->meeting_lng);

        $this->travelTo($booking->starts_at->copy()->addMinutes(31));
        $this->afterSeconds(0);

        $this->assertSame(BookingStatus::Refunded, $booking->fresh()->status);
    }

    public function test_guide_is_paid_when_only_the_tourist_did_not_come_unless_the_tourist_objects(): void
    {
        $paid = $this->booking();
        $objected = $this->booking();

        foreach ([$paid, $objected] as $booking) {
            $this->travelTo($booking->starts_at->copy()->subMinutes(5));
            app(TripService::class)->arrive($booking, $booking->tour->guide, $booking->meeting_lat, $booking->meeting_lng);
        }

        $this->travelTo($paid->starts_at->copy()->addMinutes(31));
        $this->afterSeconds(0);
        $this->assertSame(BookingStatus::NotStarted, $paid->fresh()->status);

        // The tourist has two hours to object; an objection goes to a person.
        $this->actingAs($objected->tourist)->post("/bookings/{$objected->id}/object")->assertSessionHasNoErrors();
        $this->afterSeconds(2 * 3600 + 60);

        $this->assertSame(BookingStatus::PaidOut, $paid->fresh()->status);
        $this->assertSame(BookingStatus::Dispute, $objected->fresh()->status);
        $this->assertTrue($objected->dispute->needs_admin);
    }

    // ───────── Demo scenario 3: a dispute ─────────

    public function test_a_problem_reported_during_the_tour_locks_the_payout_until_an_admin_decides(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $booking = $this->booking(tour: $this->tour(attributes: ['price_cents' => 6000]));
        $this->checkIn($booking);

        $this->travelTo($booking->starts_at->copy()->addMinutes(40));
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/problem", ['reason' => 'abandoned'])->assertSessionHasNoErrors();

        // The guide ends the tour later – the earlier report still wins: no automatic payout.
        $this->travelTo($booking->ends_at);
        $this->actingAs($booking->tour->guide)->post("/guide/bookings/{$booking->id}/end")->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Dispute, $booking->fresh()->status);

        $this->afterSeconds(7 * 24 * 3600);
        $this->assertSame(BookingStatus::Dispute, $booking->fresh()->status);
        $this->assertSame('held', $booking->payment->fresh()->status);

        // The admin sees the evidence and splits the money 50/50.
        $dispute = $booking->dispute;
        $this->actingAs($admin)->get("/admin/disputes/{$dispute->id}")->assertOk()->assertSee('The guide left me');
        $this->actingAs($admin)->post("/admin/disputes/{$dispute->id}/decide", ['decision' => 'partial', 'refund_percent' => 50, 'note' => 'Tour ended at half time.'])
            ->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Partial, $booking->status);
        $this->assertSame([3300, 3000, 300], [$booking->payment->refunded_cents, $booking->payment->transferred_cents, $booking->payment->platformCents()]);

        // A decided dispute cannot be decided again.
        $this->actingAs($admin)->post("/admin/disputes/{$dispute->id}/decide", ['decision' => 'refunded', 'note' => 'again'])->assertSessionHasErrors('booking');
    }

    public function test_a_withdrawn_report_does_not_block_the_payout(): void
    {
        $booking = $this->booking();
        $this->checkIn($booking);
        $trips = app(TripService::class);

        $trips->flagProblem($booking, $booking->tourist, ComplaintReason::Other, null, null);
        $trips->withdrawProblem($booking, $booking->tourist);
        $this->travelTo($booking->ends_at);
        $trips->endByGuide($booking, $booking->tour->guide, null, null);

        $this->assertSame(BookingStatus::Finished, $booking->fresh()->status);
    }

    public function test_safety_reports_go_to_an_admin_immediately(): void
    {
        $booking = $this->booking();
        $this->checkIn($booking);

        app(TripService::class)->flagProblem($booking, $booking->tourist, ComplaintReason::Safety, null, null);

        $this->assertSame(BookingStatus::Dispute, $booking->fresh()->status);
        $this->assertTrue($booking->dispute->needs_admin);
    }

    // ───────── Complaints after the tour ─────────

    public function test_complaints_about_taste_are_rejected_and_checkable_ones_open_a_dispute(): void
    {
        $booking = $this->booking();
        $this->checkIn($booking);
        $this->travelTo($booking->ends_at);
        app(TripService::class)->checkOut($booking, $booking->tourist, app(CheckCode::class)->current($booking, CheckCode::CHECK_OUT));

        // "I did not enjoy it" is a review, not a refund reason.
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/complaint", ['reason' => 'disliked'])->assertSessionHasErrors('booking');
        // "The guide left me" cannot be true after a joint check-out.
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/complaint", ['reason' => 'abandoned'])->assertSessionHasErrors('booking');
        $this->assertSame(BookingStatus::Finished, $booking->fresh()->status);

        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/complaint", ['reason' => 'missing_item', 'description' => 'No tasting.'])->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Dispute, $booking->fresh()->status);
        $this->assertFalse($booking->dispute->needs_admin);
    }

    public function test_guide_and_tourist_can_settle_a_dispute_between_themselves(): void
    {
        $booking = $this->booking(tour: $this->tour(attributes: ['price_cents' => 6000]));
        $this->checkIn($booking);
        $this->travelTo($booking->ends_at);
        app(TripService::class)->endByGuide($booking, $booking->tour->guide, null, null);
        app(DisputeService::class)->fileComplaint($booking, $booking->tourist, ComplaintReason::Late, null);

        $this->actingAs($booking->tour->guide)->post("/guide/bookings/{$booking->id}/offer", ['percent' => 25])->assertSessionHasNoErrors();
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/accept-offer")->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Partial, $booking->status);
        $this->assertSame([1650, 4500, 450], [$booking->payment->refunded_cents, $booking->payment->transferred_cents, $booking->payment->platformCents()]);
        $this->assertSame('agreed', $booking->dispute->resolution);
    }

    public function test_the_complaint_window_is_longer_without_a_joint_check_out_and_shorter_after_a_yes(): void
    {
        $guide = $this->guide();
        $booking = $this->booking(tour: $this->tour($guide));
        $this->checkIn($booking);
        $this->travelTo($booking->ends_at);
        app(TripService::class)->endByGuide($booking, $guide, null, null);

        // A new guide's first tours: 72 hours.
        $this->assertEqualsWithDelta(72 * 3600, now()->diffInSeconds($booking->fresh()->complaint_deadline), 5);

        // The tourist says "everything was fine": 2 hours from now.
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/confirm")->assertSessionHasNoErrors();
        $this->assertEqualsWithDelta(2 * 3600, now()->diffInSeconds($booking->fresh()->complaint_deadline), 5);

        // After the window a complaint is too late.
        $this->travel(3)->hours();
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/complaint", ['reason' => 'late'])->assertSessionHasErrors('booking');
    }

    public function test_a_tour_nobody_closed_ends_at_the_planned_time_and_is_paid_after_the_window(): void
    {
        $booking = $this->booking();
        $this->checkIn($booking);

        $this->travelTo($booking->ends_at->copy()->addHours(2)->addMinute());
        $this->afterSeconds(0);

        $booking->refresh();
        $this->assertSame(BookingStatus::Finished, $booking->status);
        $this->assertSame('auto', $booking->closed_by);
        $this->assertTrue($booking->closed_at->equalTo($booking->ends_at));
    }

    // ───────── Cancellation before the tour ─────────

    public function test_cancellation_refunds_depend_on_how_early_the_tourist_cancels(): void
    {
        $service = app(BookingService::class);
        $tour = fn () => $this->tour(attributes: ['price_cents' => 6000]);

        // [hours before start, back to tourist, to guide, platform keeps]
        foreach ([[72, 6600, 0, 0], [36, 3000, 3000, 600], [12, 0, 6000, 600]] as [$hours, $refund, $guide, $platform]) {
            $booking = $service->cancelByTourist($this->booking(tour: $tour(), hours: $hours));
            $payment = $booking->payment;

            $this->assertSame(BookingStatus::Cancelled, $booking->status);
            $this->assertSame([$refund, $guide, $platform], [$payment->refunded_cents, $payment->transferred_cents, $payment->platformCents()], "{$hours} h before the start");
        }
    }

    public function test_a_guide_who_cancels_refunds_everything_and_three_cancellations_block_new_bookings(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide, type: 'group');
        $slot = $tour->slots()->create(['starts_at' => now()->addWeek(), 'capacity' => 6]);
        $service = app(BookingService::class);

        $booking = $service->book(User::factory()->create(), $tour, 4, slot: $slot);
        $this->assertSame(4, $slot->fresh()->booked);

        $this->actingAs($guide)->post("/guide/bookings/{$booking->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame($booking->total_cents, $booking->payment->fresh()->refunded_cents);
        $this->assertSame(0, $slot->fresh()->booked); // the places are free again

        $service->cancelByGuide($service->book(User::factory()->create(), $tour, 1, slot: $slot));
        $service->cancelByGuide($service->book(User::factory()->create(), $tour, 1, slot: $slot));

        $this->expectException(BookingException::class);
        $service->book(User::factory()->create(), $tour, 1, slot: $slot);
    }

    // ───────── Rules at booking time ─────────

    public function test_a_group_tour_cannot_be_oversold(): void
    {
        $tour = $this->tour(type: 'group');
        $slot = $tour->slots()->create(['starts_at' => now()->addWeek(), 'capacity' => 4]);
        $service = app(BookingService::class);

        $first = $service->book(User::factory()->create(), $tour, 3, slot: $slot);
        $this->assertSame(3 * 2000, $first->price_cents); // price is per person

        $this->expectException(BookingException::class);
        $service->book(User::factory()->create(), $tour, 2, slot: $slot);
    }

    public function test_bookings_must_be_in_the_future_within_60_days_and_must_not_overlap(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide);
        $tourist = User::factory()->create();
        $book = fn (User $who, \DateTimeInterface $when) => $this->actingAs($who)->post("/tours/{$tour->id}/bookings", [
            'people' => 1, 'date' => $when->format('Y-m-d'), 'time' => '10:00',
        ]);

        $book($tourist, now()->subDay())->assertSessionHasErrors('booking');
        $book($tourist, now()->addDays(61))->assertSessionHasErrors('booking');
        $book($tourist, now()->addDays(5))->assertSessionHasNoErrors();

        // The guide is busy then – nobody else can take the same time.
        $book(User::factory()->create(), now()->addDays(5))->assertSessionHasErrors('booking');
        $this->assertSame(1, Booking::count());
    }

    public function test_a_slot_from_another_tour_cannot_be_used(): void
    {
        $tour = $this->tour(type: 'group');
        $foreignSlot = $this->tour(type: 'group')->slots()->create(['starts_at' => now()->addWeek(), 'capacity' => 4]);

        $this->actingAs(User::factory()->create())
            ->post("/tours/{$tour->id}/bookings", ['people' => 1, 'tour_slot_id' => $foreignSlot->id])
            ->assertSessionHasErrors('booking');
    }

    public function test_a_code_only_works_for_its_own_booking_and_for_about_a_minute(): void
    {
        $codes = app(CheckCode::class);
        $booking = $this->booking();
        $other = $this->booking();
        $this->travelTo($booking->starts_at);

        $code = $codes->current($booking, CheckCode::CHECK_IN);
        $this->assertTrue($codes->isValid($booking, CheckCode::CHECK_IN, $code));
        $this->assertFalse($codes->isValid($other, CheckCode::CHECK_IN, $code));

        $this->travel(61)->seconds(); // a screenshot sent to someone else is too old by now
        $this->assertFalse($codes->isValid($booking, CheckCode::CHECK_IN, $code));
    }
}
