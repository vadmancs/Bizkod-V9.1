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
use App\Support\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsMarketplace;
use Tests\TestCase;

/**
 * The booking and payment flow from the team's process document.
 * Example amounts: two adults on a €30 tour = €60. The tourist pays €60 after the tour,
 * the platform keeps 10% for the people who came (€6) and the guide gets €54.
 */
class BookingFlowTest extends TestCase
{
    use BuildsMarketplace, RefreshDatabase;

    // ───────── Demo scenario 1: a normal tour ─────────

    public function test_normal_tour_pay_check_in_check_out_and_automatic_payout(): void
    {
        $guide = $this->guide();
        $tourist = User::factory()->create();
        $tour = $this->tour($guide, attributes: ['price_cents' => 3000]);
        $form = ['adults' => 2, 'date' => now()->addDays(3)->toDateString(), 'time' => '10:00'];

        // The full price is shown before paying.
        $this->actingAs($tourist)->get("/tours/{$tour->id}/checkout?".http_build_query($form))
            ->assertOk()->assertSee('2 × adult · €30')->assertSee('€60')->assertSee('Charged today');

        // Booking is instant – the guide does not have to accept – and nothing is charged yet.
        $this->actingAs($tourist)->post("/tours/{$tour->id}/bookings", $form)->assertSessionHasNoErrors();
        $booking = Booking::sole();
        $this->assertSame(BookingStatus::Booked, $booking->status);
        $this->assertSame([3000, 6000], [$booking->unit_price_cents, $booking->price_cents]);
        $this->assertSame(['authorized', 6000, 0], [$booking->payment->status, $booking->payment->amount_cents, $booking->payment->captured_cents]);

        // Nothing can happen days before the tour.
        $near = ['lat' => $booking->meeting_lat, 'lng' => $booking->meeting_lng];
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/arrive", $near)->assertSessionHasErrors('booking');
        $this->actingAs($guide)->post("/guide/bookings/{$booking->id}/start")->assertSessionHasErrors('booking');

        // On the day: the guide cannot start before both pressed "I've arrived".
        $this->travelTo($booking->starts_at->copy()->subMinutes(5));
        $this->actingAs($guide)->post("/guide/bookings/{$booking->id}/start")->assertSessionHasErrors('booking');
        $this->actingAs($guide)->post("/guide/bookings/{$booking->id}/arrive", $near)->assertSessionHasNoErrors();
        $this->actingAs($guide)->post("/guide/bookings/{$booking->id}/start")->assertSessionHasErrors('booking');
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/arrive", $near)->assertSessionHasNoErrors();
        $this->actingAs($guide)->get("/guide/bookings/{$booking->id}")->assertOk()->assertSee('Start the tour');
        $this->actingAs($tourist)->get("/bookings/{$booking->id}")->assertOk()->assertSee('You are both here');

        $this->actingAs($guide)->post("/guide/bookings/{$booking->id}/start")->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::InProgress, $booking->fresh()->status);

        // At the end the tourist types the check-out code from the guide's phone. A wrong code fails.
        $code = fn () => app(CheckCode::class)->current($booking);
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/check-out", ['code' => '000000'])->assertSessionHasErrors('booking');
        $this->actingAs($guide)->getJson("/guide/bookings/{$booking->id}/code")->assertOk()->assertJsonPath('code', $code());

        $this->travelTo($booking->ends_at);
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/check-out", ['code' => $code()])->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Finished, $booking->fresh()->status);

        // Nothing is charged or paid during the 2-hour complaint window…
        $this->afterSeconds(3600);
        $this->assertSame(BookingStatus::Finished, $booking->fresh()->status);
        $this->assertSame('authorized', $booking->payment->fresh()->status);

        // …then the tourist is charged, the platform keeps 10% and the guide gets the rest.
        $this->afterSeconds(3700);
        $booking->refresh();
        $this->assertSame(BookingStatus::PaidOut, $booking->status);
        $this->assertSame([6000, 0, 5400, 600], [$booking->payment->captured_cents, $booking->payment->released_cents, $booking->payment->transferred_cents, $booking->payment->platformCents()]);
        $this->assertSame(600, $booking->platform_fee_cents);
    }

    // ───────── Demo scenario 2: the guide does not come ─────────

    public function test_tourist_is_not_charged_when_the_guide_does_not_show_up(): void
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
        $this->assertSame([0, $booking->price_cents, 0], [$booking->payment->captured_cents, $booking->payment->released_cents, $booking->payment->transferred_cents]);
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

        // Nobody came, so the guide pays no fee: the whole price goes to the guide.
        $this->assertSame(BookingStatus::PaidOut, $paid->fresh()->status);
        $this->assertSame([4000, 4000, 0], [$paid->payment->captured_cents, $paid->payment->transferred_cents, $paid->payment->platformCents()]);
        $this->assertSame(BookingStatus::Dispute, $objected->fresh()->status);
        $this->assertTrue($objected->dispute->needs_admin);
    }

    // ───────── Demo scenario 3: a dispute ─────────

    public function test_a_problem_reported_during_the_tour_locks_the_payout_until_an_admin_decides(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $booking = $this->booking(tour: $this->tour(attributes: ['price_cents' => 3000]));
        $this->checkIn($booking);

        $this->travelTo($booking->starts_at->copy()->addMinutes(40));
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/problem", ['reason' => 'abandoned'])->assertSessionHasNoErrors();

        // The guide ends the tour later – the earlier report still wins: no automatic payout.
        $this->travelTo($booking->ends_at);
        $this->actingAs($booking->tour->guide)->post("/guide/bookings/{$booking->id}/end")->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Dispute, $booking->fresh()->status);

        $this->afterSeconds(7 * 24 * 3600);
        $this->assertSame(BookingStatus::Dispute, $booking->fresh()->status);
        $this->assertSame('authorized', $booking->payment->fresh()->status);

        // The admin sees the evidence and decides that half of the price is not charged.
        $dispute = $booking->dispute;
        $this->actingAs($admin)->get("/admin/disputes/{$dispute->id}")->assertOk()->assertSee('The guide left me');
        $this->actingAs($admin)->post("/admin/disputes/{$dispute->id}/decide", ['decision' => 'partial', 'refund_percent' => 50, 'note' => 'Tour ended at half time.'])
            ->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Partial, $booking->status);
        $this->assertSame([3000, 2700, 300], [$booking->payment->released_cents, $booking->payment->transferred_cents, $booking->payment->platformCents()]);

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
        app(TripService::class)->checkOut($booking, $booking->tourist, app(CheckCode::class)->current($booking));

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
        $booking = $this->booking(tour: $this->tour(attributes: ['price_cents' => 3000]));
        $this->checkIn($booking);
        $this->travelTo($booking->ends_at);
        app(TripService::class)->endByGuide($booking, $booking->tour->guide, null, null);
        app(DisputeService::class)->fileComplaint($booking, $booking->tourist, ComplaintReason::Late, null);

        $this->actingAs($booking->tour->guide)->post("/guide/bookings/{$booking->id}/offer", ['percent' => 25])->assertSessionHasNoErrors();
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/accept-offer")->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Partial, $booking->status);
        $this->assertSame([1500, 4050, 450], [$booking->payment->released_cents, $booking->payment->transferred_cents, $booking->payment->platformCents()]);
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
        $tour = fn () => $this->tour(attributes: ['price_cents' => 3000]);

        // [hours before start, not charged, charged and paid to the guide, platform keeps] – nobody came, so no fee
        foreach ([[72, 6000, 0, 0], [36, 3000, 3000, 0], [12, 0, 6000, 0]] as [$hours, $refund, $guide, $platform]) {
            $booking = $service->cancelByTourist($this->booking(tour: $tour(), hours: $hours));
            $payment = $booking->payment;

            $this->assertSame(BookingStatus::Cancelled, $booking->status);
            $this->assertSame([$refund, $guide, $platform], [$payment->released_cents, $payment->transferred_cents, $payment->platformCents()], "{$hours} h before the start");
        }
    }

    public function test_a_guide_who_cancels_refunds_everything_and_three_cancellations_block_new_bookings(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide, type: 'group');
        $slot = $tour->slots()->create(['starts_at' => now()->addWeek(), 'capacity' => 6]);
        $service = app(BookingService::class);

        $booking = $service->book(User::factory()->create(), $tour, new Party(4), slot: $slot);
        $this->assertSame(4, $slot->fresh()->booked);

        $this->actingAs($guide)->post("/guide/bookings/{$booking->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame([0, $booking->price_cents], [$booking->payment->fresh()->captured_cents, $booking->payment->fresh()->released_cents]);
        $this->assertSame(0, $slot->fresh()->booked); // the places are free again

        $service->cancelByGuide($service->book(User::factory()->create(), $tour, new Party(1), slot: $slot));
        $service->cancelByGuide($service->book(User::factory()->create(), $tour, new Party(1), slot: $slot));

        $this->expectException(BookingException::class);
        $service->book(User::factory()->create(), $tour, new Party(1), slot: $slot);
    }

    // ───────── Rules at booking time ─────────

    public function test_a_group_tour_cannot_be_oversold(): void
    {
        $tour = $this->tour(type: 'group');
        $slot = $tour->slots()->create(['starts_at' => now()->addWeek(), 'capacity' => 4]);
        $service = app(BookingService::class);

        $first = $service->book(User::factory()->create(), $tour, new Party(3), slot: $slot);
        $this->assertSame(3 * 2000, $first->price_cents); // price is per adult

        $this->expectException(BookingException::class);
        $service->book(User::factory()->create(), $tour, new Party(2), slot: $slot);
    }

    public function test_bookings_must_be_in_the_future_within_60_days_and_must_not_overlap(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide);
        $tourist = User::factory()->create();
        $book = fn (User $who, \DateTimeInterface $when) => $this->actingAs($who)->post("/tours/{$tour->id}/bookings", [
            'adults' => 1, 'date' => $when->format('Y-m-d'), 'time' => '10:00',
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
            ->post("/tours/{$tour->id}/bookings", ['adults' => 1, 'tour_slot_id' => $foreignSlot->id])
            ->assertSessionHasErrors('booking');
    }

    public function test_a_code_only_works_for_its_own_booking_and_for_about_a_minute(): void
    {
        $codes = app(CheckCode::class);
        $booking = $this->booking();
        $other = $this->booking();
        $this->travelTo($booking->starts_at);

        $code = $codes->current($booking);
        $this->assertTrue($codes->isValid($booking, $code));
        $this->assertFalse($codes->isValid($other, $code));

        $this->travel(61)->seconds(); // a screenshot sent to someone else is too old by now
        $this->assertFalse($codes->isValid($booking, $code));
    }

    // ───────── Starting the tour ─────────

    public function test_a_far_away_arrival_does_not_let_the_guide_start(): void
    {
        $booking = $this->booking();
        $trips = app(TripService::class);
        $this->travelTo($booking->starts_at);

        $trips->arrive($booking, $booking->tour->guide, $booking->meeting_lat, $booking->meeting_lng);
        $trips->arrive($booking, $booking->tourist, $booking->meeting_lat + 0.02, $booking->meeting_lng); // 2 km away

        $this->actingAs($booking->tour->guide)->post("/guide/bookings/{$booking->id}/start", ['force' => 1])->assertSessionHasErrors('booking');
        $this->assertSame(BookingStatus::Booked, $booking->fresh()->status);
    }

    public function test_group_tour_starts_for_everybody_or_is_force_started_without_missing_guests(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide, 'group');
        $slot = $tour->slots()->create(['starts_at' => now()->addDays(3)->setTime(10, 0), 'capacity' => 6]);
        $bookings = app(BookingService::class);
        [$anna, $ben, $late] = User::factory()->count(3)->create()->all();
        $a = $bookings->book($anna, $tour, new Party(1), $slot);
        $b = $bookings->book($ben, $tour, new Party(2), $slot->fresh());
        $c = $bookings->book($late, $tour, new Party(1), $slot->fresh());
        $trips = app(TripService::class);
        $point = [$a->meeting_lat, $a->meeting_lng];

        // The guide presses "I've arrived" once; it counts for every booking of the date.
        $this->travelTo($slot->starts_at->copy()->subMinutes(5));
        $trips->arrive($a, $guide, ...$point);
        $this->assertTrue($c->hasValidArrival($guide->id));

        $trips->arrive($a, $anna, ...$point);
        $trips->arrive($b, $ben, ...$point);
        $this->actingAs($guide)->get("/guide/bookings/{$a->id}")->assertOk()->assertSee('2 of 3 bookings arrived');

        // One guest is missing: no normal start, and no forced start before the waiting time is over.
        $this->actingAs($guide)->post("/guide/bookings/{$a->id}/start")->assertSessionHasErrors('booking');
        $this->actingAs($guide)->post("/guide/bookings/{$a->id}/start", ['force' => 1])->assertSessionHasErrors('booking');
        $this->assertSame(BookingStatus::Booked, $a->fresh()->status);

        // After the waiting time the guide starts without the missing guest.
        $this->travelTo($slot->starts_at->copy()->addSeconds(config('booking.force_start_after') + 1));
        $this->actingAs($guide)->post("/guide/bookings/{$a->id}/start", ['force' => 1])->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::InProgress, $a->fresh()->status);
        $this->assertSame(BookingStatus::InProgress, $b->fresh()->status);
        $this->assertSame(BookingStatus::NotStarted, $c->fresh()->status);

        // The missing guest can still object; otherwise the guide is paid for that booking.
        $this->afterSeconds(config('booking.noshow_objection') + 1);
        $this->assertSame(BookingStatus::PaidOut, $c->fresh()->status);
    }

    // ───────── Adults, children and babies ─────────

    public function test_children_pay_half_babies_are_free_and_the_guides_limits_are_kept(): void
    {
        $tour = $this->tour(attributes: ['price_cents' => 4000, 'max_adults' => 3, 'max_children' => 2]);
        $tourist = User::factory()->create();
        $form = fn (array $party) => $party + ['date' => now()->addDays(3)->toDateString(), 'time' => '10:00'];

        // 2 adults × €40 + 1 child × €20 + 1 baby × €0 = €100
        $this->actingAs($tourist)->get("/tours/{$tour->id}/checkout?".http_build_query($form(['adults' => 2, 'children' => 1, 'babies' => 1])))
            ->assertOk()->assertSee('1 × child · €20')->assertSee('1 × baby')->assertSee('€100');

        // The guide's limits: 3 adults, 2 children. No booking without an adult.
        $post = fn (array $party) => $this->actingAs($tourist)->post("/tours/{$tour->id}/bookings", $form($party));
        $post(['adults' => 4])->assertSessionHasErrors('booking');
        $post(['adults' => 1, 'children' => 3])->assertSessionHasErrors('booking');
        $post(['adults' => 0, 'children' => 1])->assertSessionHasErrors('adults');
        $post(['adults' => 1, 'babies' => 9])->assertSessionHasErrors('babies');
        $this->assertSame(0, Booking::count());

        $post(['adults' => 2, 'children' => 1, 'babies' => 1])->assertSessionHasNoErrors();
        $booking = Booking::sole();
        $this->assertSame([2, 1, 1, 4, 10000], [$booking->adults, $booking->children, $booking->babies, $booking->people, $booking->price_cents]);

        // A price sent by the browser is ignored.
        $this->assertSame(10000, $booking->payment->amount_cents);
    }

    public function test_an_adults_only_tour_refuses_children(): void
    {
        $tour = $this->tour(attributes: ['max_children' => 0]);

        $this->expectExceptionMessage('adults only');
        app(BookingService::class)->book(User::factory()->create(), $tour, new Party(2, 1), startsAt: now()->addDays(2));
    }

    public function test_on_a_group_date_the_limits_count_for_all_bookings_together_and_babies_take_no_place(): void
    {
        $tour = $this->tour(type: 'group', attributes: ['max_adults' => 4, 'max_children' => 2]);
        $slot = $tour->slots()->create(['starts_at' => now()->addWeek(), 'capacity' => 8]);
        $service = app(BookingService::class);
        $book = fn (Party $party) => $service->book(User::factory()->create(), $tour, $party, slot: $slot);

        $book(new Party(3, 1, 2));
        $this->assertSame(4, $slot->fresh()->booked); // the two babies are not counted

        // One adult place and one child place are left.
        try {
            $book(new Party(2));
            $this->fail('A fifth adult was accepted.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('for adults on that date: 1', $e->getMessage());
        }
        try {
            $book(new Party(1, 2));
            $this->fail('A third child was accepted.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('for children on that date: 1', $e->getMessage());
        }

        $book(new Party(1, 1));
        $this->assertSame(6, $slot->fresh()->booked);
    }

    // ───────── The guide pays only for the people who came ─────────

    public function test_the_fee_is_taken_only_for_the_people_the_guide_counted_at_the_start(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide, attributes: ['price_cents' => 4000]);
        $booking = app(BookingService::class)->book(User::factory()->create(), $tour, new Party(3, 2, 1), startsAt: now()->addDays(3));
        $this->assertSame(3 * 4000 + 2 * 2000, $booking->price_cents); // €160

        $trips = app(TripService::class);
        $this->travelTo($booking->starts_at->copy()->subMinutes(5));
        $trips->arrive($booking, $guide, $booking->meeting_lat, $booking->meeting_lng);
        $trips->arrive($booking, $booking->tourist, $booking->meeting_lat, $booking->meeting_lng);
        $start = fn (array $count) => $this->actingAs($guide)->post("/guide/bookings/{$booking->id}/start", ['attended' => [$booking->id => $count]]);

        // The guide cannot count more people than were booked, and not zero.
        $start(['adults' => 4, 'children' => 2])->assertSessionHasErrors('booking');
        $start(['adults' => 0, 'children' => 0])->assertSessionHasErrors('booking');

        // Two adults and one child came. One adult and one child stayed at the hotel.
        $start(['adults' => 2, 'children' => 1])->assertSessionHasNoErrors();
        $booking->refresh();
        $this->assertSame([2, 1], [$booking->attended_adults, $booking->attended_children]);
        $this->actingAs($booking->tourist)->get("/bookings/{$booking->id}")->assertOk()->assertSee('2 adults, 1 child');

        $this->travelTo($booking->ends_at);
        $trips->checkOut($booking, $booking->tourist, app(CheckCode::class)->current($booking));
        $this->afterSeconds(2 * 3600 + 60);

        // The tourist pays for everybody booked (the places were kept): €160.
        // The fee is 10% of the people who came: 2 × €40 + 1 × €20 = €100 → €10. The guide gets €150.
        $payment = $booking->payment->fresh();
        $this->assertSame([16000, 0, 15000, 1000], [$payment->captured_cents, $payment->released_cents, $payment->transferred_cents, $payment->platformCents()]);
    }

    public function test_the_head_count_only_works_for_bookings_of_this_start(): void
    {
        $booking = $this->booking();
        $other = $this->booking();
        $trips = app(TripService::class);
        $this->travelTo($booking->starts_at->copy()->subMinutes(5));
        $trips->arrive($booking, $booking->tour->guide, $booking->meeting_lat, $booking->meeting_lng);
        $trips->arrive($booking, $booking->tourist, $booking->meeting_lat, $booking->meeting_lng);

        // A count for somebody else's booking is ignored.
        $this->actingAs($booking->tour->guide)->post("/guide/bookings/{$booking->id}/start", ['attended' => [$other->id => ['adults' => 1, 'children' => 0]]])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $booking->fresh()->attended_adults);
        $this->assertNull($other->fresh()->attended_adults);
        $this->assertSame(BookingStatus::Booked, $other->fresh()->status);
    }
}
