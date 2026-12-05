<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus as Status;
use App\Models\Agency;
use App\Models\City;
use App\Models\OutboxMessage;
use App\Models\PayoutDetail;
use App\Models\User;
use App\Models\VerificationAudit;
use App\Services\Booking\BookingService;
use App\Services\Booking\TripService;
use App\Services\Verification\VerificationService;
use App\Support\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\Feature\Concerns\BuildsMarketplace;
use Tests\TestCase;

/**
 * Guide registration, verification and the reviewer panel
 * (docs/guide-onboarding-spec.md), plus what depends on it: the calendar,
 * payout details, reviews, reports and agency badges.
 */
class GuideVerificationTest extends TestCase
{
    use BuildsMarketplace, RefreshDatabase;

    private const FORM = [
        'role' => 'guide', 'first_name' => 'Mila', 'last_name' => 'Popov', 'username' => 'mila_p', 'email' => 'mila@example.com',
        'phone' => '+381641234567', 'password' => 'Str0ngPassword', 'password_confirmation' => 'Str0ngPassword',
        'declaration' => 1, 'terms' => 1, 'ministry_consent' => 1,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function admin(): User
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        DB::table('call_availabilities')->insert(array_map(fn (int $day) => ['user_id' => $admin->id, 'weekday' => $day, 'starts' => '09:00', 'ends' => '17:00'], range(1, 7)));

        return $admin;
    }

    /** @return array<string, mixed> */
    private function documents(array $override = []): array
    {
        return $override + [
            'id_front' => UploadedFile::fake()->image('id1.jpg', 400, 300), 'id_back' => UploadedFile::fake()->image('id2.jpg', 400, 300),
            'licence_front' => UploadedFile::fake()->image('l1.png', 400, 300), 'licence_back' => UploadedFile::fake()->image('l2.png', 400, 300),
            'licence_number' => 'TV-004711', 'licence_expires_at' => today()->addYear()->toDateString(),
            'city_id' => $this->city()->id, 'languages' => ['English'], 'is_local_guide' => 0,
        ];
    }

    // ───────── Page 1: registration ─────────

    public function test_a_guide_must_accept_the_declaration_and_give_a_serbian_phone_number(): void
    {
        $this->post('/register', ['declaration' => 0] + self::FORM)->assertSessionHasErrors('declaration');
        $this->post('/register', ['terms' => 0] + self::FORM)->assertSessionHasErrors('terms');
        $this->post('/register', ['phone' => '0641234567'] + self::FORM)->assertSessionHasErrors('phone');
        $this->post('/register', ['username' => 'bad name!'] + self::FORM)->assertSessionHasErrors('username');
        $this->assertSame(0, User::count());

        $this->post('/register', self::FORM)->assertRedirect('/home');
        $guide = User::sole();
        $this->assertSame(['Mila Popov', UserRole::Guide, Status::Registered], [$guide->name, $guide->role, $guide->verification->status]);
        $this->assertTrue($guide->verification->ministry_consent);

        // What was agreed to is kept with the text version and the address it came from.
        $this->assertEqualsCanonicalizing(['guide_declaration', 'terms', 'ministry_consent'], $guide->consents->pluck('type')->all());
        $this->assertSame([config('verification.texts.guide_declaration'), '127.0.0.1'], [$guide->consents->firstWhere('type', 'guide_declaration')->version, $guide->consents->first()->ip]);

        // Until the call is booked every guide page leads to the verification steps.
        $this->actingAs($guide)->get('/home')->assertRedirect('/guide/verification');
        $this->actingAs($guide)->get('/guide/tours')->assertRedirect('/guide/verification');
        $this->actingAs($guide)->get('/guide/calendar')->assertRedirect('/guide/verification');
        $this->actingAs($guide)->get('/guide/verification')->assertOk()->assertSee('Confirm your e-mail address and phone number');
    }

    // ───────── Pages 2–4 and the decision ─────────

    public function test_the_whole_verification_from_contact_check_to_live_tours(): void
    {
        $admin = $this->admin();
        $this->post('/register', self::FORM);
        $guide = User::where('email', 'mila@example.com')->sole();
        $this->actingAs($guide);

        // E-mail: the signed link from the message. A changed link does not work.
        $link = OutboxMessage::where('user_id', $guide->id)->sole()->action_url;
        $this->get($link.'x')->assertForbidden();
        $this->get($link)->assertRedirect('/guide/verification');
        $this->assertNotNull($guide->fresh()->email_verified_at);
        $this->assertSame(Status::Registered, $guide->verification->fresh()->status);   // phone still missing

        // Phone: a wrong code fails, a second code needs 60 seconds, the right code works once.
        config(['booking.demo_mode' => true]);
        $code = $this->post('/guide/verification/phone')->assertSessionHasNoErrors()->getSession()->get('demo_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertStringNotContainsString($code, (string) $guide->verification->fresh()->phone_code_hash);
        $this->post('/guide/verification/phone')->assertSessionHasErrors('booking');
        $this->post('/guide/verification/phone/confirm', ['code' => $code === '000000' ? '111111' : '000000'])->assertSessionHasErrors('booking');
        $this->post('/guide/verification/phone/confirm', ['code' => $code])->assertSessionHasNoErrors();
        $this->assertSame(Status::ContactVerified, $guide->verification->fresh()->status);

        // Documents: an expired card and a non-image are refused.
        $this->post('/guide/verification/documents', $this->documents(['licence_expires_at' => today()->subDay()->toDateString()]))->assertSessionHasErrors('licence_expires_at');
        $this->post('/guide/verification/documents', $this->documents(['id_front' => UploadedFile::fake()->create('virus.php', 10, 'text/x-php')]))->assertSessionHasErrors('id_front');
        $this->post('/guide/verification/documents', $this->documents(['id_back' => null]))->assertSessionHasErrors('booking');
        $this->post('/guide/verification/documents', $this->documents())->assertSessionHasNoErrors();

        $verification = $guide->verification->fresh();
        $this->assertSame(Status::DocumentsUploaded, $verification->status);
        $this->assertCount(4, $verification->documents);
        // On disk the photo is encrypted and has a random name.
        $stored = Storage::disk('local')->get($verification->documents['id_front']['path']);
        $this->assertStringNotContainsString('JFIF', $stored);
        $this->assertStringNotContainsString('id1', $verification->documents['id_front']['path']);

        // Video call: only a free 5-minute slot of a responsible reviewer can be booked.
        $slot = today()->addDays(2)->setTime(10, 5);
        $this->post('/guide/verification/call', ['slot' => today()->addDays(2)->format('Y-m-d').' 03:00'])->assertSessionHasErrors('booking');
        $this->post('/guide/verification/call', ['slot' => $slot->format('Y-m-d H:i')])->assertRedirect('/guide/verification');
        $verification->refresh();
        $this->assertSame([Status::CallBooked, $admin->id], [$verification->status, $verification->call->host_id]);
        $this->assertStringStartsWith('https://meet.jit.si/localoop-verify-', $verification->call->link());
        $this->get('/guide/verification')->assertOk()->assertSee('Waiting for verification');

        // From now on the guide can prepare a profile and a tour – still hidden from tourists.
        $this->get('/guide/tours')->assertOk();
        $guide->guideProfile()->create(['city_id' => $this->city()->id, 'headline' => 'Hi', 'languages' => ['English'], 'years_experience' => 1]);
        $tour = $this->tour($guide);
        $tourist = User::factory()->create();
        $this->actingAs($tourist)->get("/tours/{$tour->id}")->assertForbidden();
        $this->actingAs($tourist)->get('/')->assertDontSee($tour->title);
        $this->actingAs($tourist)->get("/guides/{$guide->id}")->assertNotFound();

        // The reviewer: approval needs the four ticks from the call.
        $review = "/review/applications/{$verification->id}";
        $this->actingAs($admin)->get($review)->assertOk()->assertSee('TV-004711')->assertSee('Mila Popov');
        $this->actingAs($admin)->post("{$review}/approve")->assertSessionHasErrors('booking');
        $this->actingAs($admin)->put($review, ['checklist' => ['face' => 1, 'card_shown' => 1, 'name' => 1, 'number' => 1], 'notes' => 'All fine.'])->assertSessionHasNoErrors();
        $paths = array_column($verification->documents, 'path');
        $this->actingAs($admin)->post("{$review}/approve")->assertSessionHasNoErrors();

        $verification->refresh();
        $this->assertSame([Status::Verified, $admin->id], [$verification->status, $verification->decided_by]);
        // Data minimisation: the photos are gone, the result stays.
        $this->assertNull($verification->documents);
        foreach ($paths as $path) {
            Storage::disk('local')->assertMissing($path);
        }
        $this->assertSame('TV-004711', $verification->licence_number);

        // The tour is live and the guide was told.
        $this->actingAs($tourist)->get("/tours/{$tour->id}")->assertOk();
        $this->actingAs($tourist)->get('/')->assertSee($tour->title);
        $this->assertTrue(OutboxMessage::where('user_id', $guide->id)->where('subject', 'like', '%verified%')->exists());

        // Every step is in the audit log.
        $this->assertEqualsCanonicalizing(
            ['registered', 'contact_verified', 'documents_uploaded', 'call_booked', 'review_saved', 'approved', 'documents_deleted'],
            VerificationAudit::where('guide_id', $guide->id)->pluck('action')->all(),
        );

        // "Confirmed by the Ministry" is possible because the guide consented.
        $this->actingAs($admin)->post("{$review}/ministry")->assertSessionHasNoErrors();
        $this->assertNotNull($verification->fresh()->ministry_confirmed_at);
    }

    public function test_a_call_slot_can_be_taken_only_once_and_moved_until_two_hours_before(): void
    {
        $this->admin();
        $first = $this->guide(Status::DocumentsUploaded);
        $second = $this->guide(Status::DocumentsUploaded);
        $slot = today()->addDay()->setTime(11, 0)->format('Y-m-d H:i');

        $this->actingAs($first)->post('/guide/verification/call', ['slot' => $slot])->assertSessionHasNoErrors();
        $this->actingAs($second)->post('/guide/verification/call', ['slot' => $slot])->assertSessionHasErrors('booking');
        $this->actingAs($second)->get('/guide/verification')->assertOk()->assertDontSee('value="'.$slot.'"', false);

        // Moving the call frees the old slot.
        $this->actingAs($first)->post('/guide/verification/call', ['slot' => today()->addDay()->setTime(11, 5)->format('Y-m-d H:i')])->assertSessionHasNoErrors();
        $this->actingAs($second)->post('/guide/verification/call', ['slot' => $slot])->assertSessionHasNoErrors();

        // Less than two hours before the call it cannot be moved any more.
        $this->travelTo(today()->addDay()->setTime(9, 30));
        $this->actingAs($first)->post('/guide/verification/call', ['slot' => today()->setTime(15, 0)->format('Y-m-d H:i')])->assertSessionHasErrors('booking');
    }

    public function test_reject_and_ask_for_a_new_photo(): void
    {
        $admin = $this->admin();
        $guide = $this->guide(Status::ContactVerified);
        $this->actingAs($guide)->post('/guide/verification/documents', $this->documents())->assertSessionHasNoErrors();
        $verification = $guide->verification->fresh();
        $review = "/review/applications/{$verification->id}";

        // A new photo is asked for: the guide uploads only that one.
        $this->actingAs($admin)->post("{$review}/ask", ['document' => 'licence_back', 'message' => 'Too dark to read.'])->assertSessionHasNoErrors();
        $this->assertSame(Status::NeedsResubmission, $verification->fresh()->status);
        $this->actingAs($guide)->get('/guide/verification')->assertSee('Too dark to read.');
        $old = $verification->fresh()->documents['licence_back']['path'];
        $this->actingAs($guide)->post('/guide/verification/documents', ['id_front' => UploadedFile::fake()->image('x.jpg')])->assertSessionHasErrors('booking');
        $this->actingAs($guide)->post('/guide/verification/documents', ['licence_back' => UploadedFile::fake()->image('new.jpg')])->assertSessionHasNoErrors();
        $this->assertSame(Status::DocumentsUploaded, $verification->fresh()->status);
        Storage::disk('local')->assertMissing($old);

        // Rejecting needs a reason; the guide sees it and the photos are deleted.
        $this->actingAs($admin)->post("{$review}/reject", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post("{$review}/reject", ['reason' => 'The card belongs to somebody else.'])->assertSessionHasNoErrors();
        $verification->refresh();
        $this->assertSame([Status::Rejected, null], [$verification->status, $verification->documents]);
        $this->actingAs($guide)->get('/guide/verification')->assertSee('The card belongs to somebody else.');
        $this->actingAs($guide)->get('/guide/tours')->assertRedirect('/guide/verification');
    }

    // ───────── Who may review ─────────

    public function test_only_reviewers_of_the_right_city_can_see_applications_and_photos(): void
    {
        $admin = $this->admin();
        $guide = $this->guide(Status::ContactVerified);
        $this->actingAs($guide)->post('/guide/verification/documents', $this->documents());
        $verification = $guide->verification->fresh();
        $review = "/review/applications/{$verification->id}";

        $agencyOf = function (?City $city): User {
            $user = User::factory()->role(UserRole::Agency)->create();
            $agency = new Agency(['name' => 'Agency '.$user->id, 'city_id' => $city?->id]);
            $agency->user_id = $user->id;
            $agency->save();

            return $user;
        };
        $local = $agencyOf($this->city());
        $elsewhere = $agencyOf(City::create(['country_id' => $this->city()->country_id, 'name' => 'Niš', 'lat' => 43.32, 'lng' => 21.9]));
        $noCity = $agencyOf(null);

        // Tourists, guides (also the applicant) and agencies of other cities are refused everywhere.
        foreach ([User::factory()->create(), $guide, $this->guide()] as $outsider) {
            $this->actingAs($outsider)->get('/review/applications')->assertForbidden();
            $this->actingAs($outsider)->get($review)->assertForbidden();
            $this->actingAs($outsider)->post("{$review}/approve")->assertForbidden();
            $this->actingAs($outsider)->get('/review/audit')->assertForbidden();
        }
        foreach ([$elsewhere, $noCity] as $agency) {
            $this->actingAs($agency)->get('/review/applications')->assertOk()->assertDontSee($guide->name);
            $this->actingAs($agency)->get($review)->assertForbidden();
            $this->actingAs($agency)->post("{$review}/reject", ['reason' => 'Not my city.'])->assertForbidden();
            $this->actingAs($agency)->put($review, ['notes' => 'x'])->assertForbidden();
        }
        $this->actingAs($local)->get('/review/applications')->assertOk()->assertSee($guide->name);
        $this->actingAs($local)->get($review)->assertOk();

        // A photo needs a signed, unexpired link AND the right reviewer.
        $signed = URL::temporarySignedRoute('review.applications.document', now()->addMinutes(5), [$verification, 'id_front']);
        $this->actingAs($admin)->get("{$review}/documents/id_front")->assertForbidden();           // no signature
        $this->actingAs($elsewhere)->get($signed)->assertForbidden();                               // wrong city
        $this->actingAs($guide)->get($signed)->assertForbidden();                                   // not a reviewer
        $this->actingAs($admin)->get($signed)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('Cache-Control', 'no-store, private');
        $this->travel(6)->minutes();
        $this->actingAs($admin)->get($signed)->assertForbidden();                                   // expired
        $this->assertSame(Status::DocumentsUploaded, $verification->fresh()->status);
    }

    // ───────── Monitoring ─────────

    public function test_an_expired_licence_hides_the_tours_and_reminders_are_sent_once(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide);
        $guide->verification->update(['licence_expires_at' => today()->addDays(50)]);
        $service = app(VerificationService::class);

        $this->assertSame(1, $service->sendLicenceReminders());
        $this->assertSame(0, $service->sendLicenceReminders());   // not twice
        $this->travel(40)->days();
        $this->assertSame(1, $service->sendLicenceReminders());   // the 14-day reminder
        $this->assertSame(0, $service->expireLicences());

        $this->travel(11)->days();
        $this->artisan('verification:daily')->assertSuccessful();
        $this->assertSame(Status::LicenceExpired, $guide->verification->fresh()->status);
        $this->get("/tours/{$tour->id}")->assertForbidden();
        $this->expectExceptionMessage('not available');
        app(BookingService::class)->book(User::factory()->create(), $tour->fresh(), new Party(1), startsAt: now()->addDays(2));
    }

    public function test_a_safety_report_suspends_the_guide_until_a_reviewer_reinstates(): void
    {
        $admin = $this->admin();
        $booking = $this->booking();
        $guide = $booking->tour->guide;
        $report = ['reason' => 'safety', 'description' => 'The guide drove us without seat belts.'];

        // Not before the tour, and not by somebody who was not on it.
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/report", $report)->assertStatus(422);
        // …and not by a tourist who booked but never came to the meeting point.
        $absent = $this->booking(tour: $this->tour($guide), hours: 24);
        $this->travelTo($absent->starts_at->copy()->addHour());
        $this->actingAs($absent->tourist)->post("/bookings/{$absent->id}/report", $report)->assertStatus(422);
        $this->assertSame(Status::Verified, $guide->verification->fresh()->status);

        $this->checkIn($booking);
        $this->travelTo($booking->starts_at->copy()->addHour());
        $this->actingAs(User::factory()->create())->post("/bookings/{$booking->id}/report", $report)->assertForbidden();

        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/report", $report)->assertSessionHasNoErrors();
        $this->assertSame(Status::Suspended, $guide->verification->fresh()->status);
        $this->get("/tours/{$booking->tour_id}")->assertForbidden();
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/report", $report)->assertStatus(422);   // once

        $this->actingAs($admin)->get('/review/monitoring')->assertOk()->assertSee('The guide drove us without seat belts.');
        $this->actingAs($admin)->post("/review/applications/{$guide->verification->id}/reinstate", ['note' => 'Checked.'])->assertSessionHasNoErrors();
        $this->assertSame(Status::Verified, $guide->verification->fresh()->status);
        $this->get("/tours/{$booking->tour_id}")->assertOk();
    }

    // ───────── Payout details ─────────

    public function test_earnings_are_held_until_the_payout_details_are_complete(): void
    {
        $guide = $this->guide(payout: false);
        $booking = $this->booking(tour: $this->tour($guide));
        $this->checkIn($booking);
        $this->travelTo($booking->ends_at);
        app(TripService::class)->endByGuide($booking, $guide, null, null);
        $this->afterSeconds(73 * 3600);

        // The tourist is charged and the booking is closed, but the guide's share waits.
        $payment = $booking->payment->fresh();
        $this->assertSame([BookingStatus::PaidOut, true, null], [$booking->fresh()->status, $payment->payout_held, $payment->paid_out_at]);
        $this->actingAs($guide)->get('/guide/payout')->assertOk()->assertSee('is waiting for you');
        $this->actingAs($guide)->get('/guide/calendar')->assertSee('Complete payout details');

        // Wrong numbers of digits are refused; "neither yet" keeps the hold.
        $form = ['type' => 'sole_trader', 'business_name' => 'Mila PR', 'pib' => '12345', 'registration_number' => '12345678', 'bank_account' => '160-0000000000000-00'];
        $this->actingAs($guide)->put('/guide/payout', $form)->assertSessionHasErrors('pib');
        $this->actingAs($guide)->put('/guide/payout', ['bank_account' => '123'] + $form)->assertSessionHasErrors('bank_account');
        $this->actingAs($guide)->put('/guide/payout', ['type' => 'association'] + $form)->assertSessionHasErrors('contract');
        $this->actingAs($guide)->put('/guide/payout', ['type' => 'none'])->assertSessionHasNoErrors();
        $this->assertTrue($payment->fresh()->payout_held);

        $this->actingAs($guide)->put('/guide/payout', ['pib' => '123456789'] + $form)->assertSessionHasNoErrors();
        $this->assertSame(false, $payment->fresh()->payout_held);
        $this->assertNotNull($payment->fresh()->paid_out_at);

        // Tax and bank numbers are encrypted in the database.
        $row = DB::table('payout_details')->where('user_id', $guide->id)->first();
        $this->assertStringNotContainsString('123456789', $row->pib);
        $this->assertSame('160000000000000000', PayoutDetail::sole()->bank_account);
    }

    // ───────── Calendar ─────────

    public function test_the_calendar_shows_a_timed_route_and_the_way_to_the_next_tour(): void
    {
        $guide = $this->guide();
        [$a, $b] = [$this->place(), $this->place()];
        $b->update(['lat' => 45.26, 'lng' => 19.86]);   // about 1.1 km north of the first stop
        $morning = $this->tour($guide, attributes: ['title' => 'Morning walk', 'duration_minutes' => 120]);
        $morning->stops()->sync([$a->id => ['position' => 0, 'minutes' => 40], $b->id => ['position' => 1, 'minutes' => null]]);
        $afternoon = $this->tour($guide, attributes: ['title' => 'Afternoon walk']);
        $afternoon->stops()->sync([$a->id => ['position' => 0]]);

        $day = today()->addDays(3);
        $service = app(BookingService::class);
        $service->book(User::factory()->create(['name' => 'Greta Guest']), $morning, new Party(2, 1), startsAt: $day->copy()->setTime(9, 0));
        $service->book(User::factory()->create(), $afternoon, new Party(1), startsAt: $day->copy()->setTime(11, 10));

        $page = $this->actingAs($guide)->get('/guide/calendar?day='.$day->toDateString())->assertOk();
        $page->assertSeeInOrder(['Morning walk', 'Be at the meeting point', '09:00', 'about 40 min here', '🚶', 'Greta Guest', '2 adults, 1 child', 'Where to go next', 'Afternoon walk']);
        // 15 minutes on foot but only 10 minutes between the tours.
        $page->assertSee('That is tight');

        // Somebody else's calendar is never shown, and another guide cannot remove my day off.
        $guide->daysOff()->create(['day' => $day->copy()->addDay()->toDateString()]);
        $other = $this->guide();
        $this->actingAs($other)->get('/guide/calendar?day='.$day->toDateString())->assertOk()->assertDontSee('Greta Guest');
        $this->actingAs($other)->delete('/guide/calendar/days-off/'.$guide->daysOff()->value('id'));
        $this->assertSame(1, $guide->daysOff()->count());
    }

    public function test_private_tours_can_only_be_booked_inside_the_guides_working_hours(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide);   // 2 hours
        $monday = now()->next('Monday');
        $hours = ['days' => [1 => ['starts' => '09:00', 'ends' => '17:00']]];

        $this->actingAs($guide)->put('/guide/calendar/hours', ['days' => [1 => ['starts' => '17:00', 'ends' => '09:00']]])->assertSessionHasErrors('days.1.ends');
        $this->actingAs($guide)->put('/guide/calendar/hours', $hours)->assertSessionHasNoErrors();
        $this->assertSame(1, $guide->availabilities()->count());

        $tourist = User::factory()->create();
        $book = fn ($when) => $this->actingAs($tourist)->post("/tours/{$tour->id}/bookings", ['adults' => 1, 'date' => $when->format('Y-m-d'), 'time' => $when->format('H:i')]);
        $book($monday->copy()->setTime(8, 0))->assertSessionHasErrors('booking');            // too early
        $book($monday->copy()->setTime(16, 0))->assertSessionHasErrors('booking');           // would end after 17:00
        $book($monday->copy()->addDay()->setTime(10, 0))->assertSessionHasErrors('booking'); // Tuesday: not working

        $this->actingAs($guide)->post('/guide/calendar/days-off', ['day' => $monday->toDateString()])->assertSessionHasNoErrors();
        $book($monday->copy()->setTime(10, 0))->assertSessionHasErrors('booking');           // day off
        $this->actingAs($guide)->delete('/guide/calendar/days-off/'.$guide->daysOff()->value('id'));
        $book($monday->copy()->setTime(10, 0))->assertSessionHasNoErrors();
    }

    // ───────── Reviews and agency badges ─────────

    public function test_only_a_tourist_who_was_on_the_tour_can_review_it_once(): void
    {
        $booking = $this->booking();
        $guide = $booking->tour->guide;
        $review = ['rating' => 4, 'comment' => 'Lovely <b>walk</b>'];

        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/review", $review)->assertStatus(422);   // tour not done
        $this->checkIn($booking);
        $this->travelTo($booking->ends_at);
        app(TripService::class)->endByGuide($booking, $guide, null, null);
        $this->afterSeconds(73 * 3600);

        $this->actingAs(User::factory()->create())->post("/bookings/{$booking->id}/review", $review)->assertForbidden();
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/review", ['rating' => 9])->assertSessionHasErrors('rating');
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/review", $review)->assertSessionHasNoErrors();
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/review", $review)->assertStatus(422);   // once

        $this->assertSame([4.0, 1], [$guide->guideProfile->fresh()->rating_avg, $guide->guideProfile->fresh()->rating_count]);
        $this->get("/guides/{$guide->id}")->assertOk()->assertSee('Lovely &lt;b&gt;walk&lt;/b&gt;', false);
    }

    public function test_a_guide_asks_for_a_badge_and_only_that_agency_can_answer(): void
    {
        $guide = $this->guide();
        $make = function (string $name): Agency {
            $agency = new Agency(['name' => $name]);
            $agency->user_id = User::factory()->role(UserRole::Agency)->create()->id;
            $agency->save();

            return $agency;
        };
        [$mine, $other] = [$make('Trusty Tours'), $make('Other Agency')];

        $this->actingAs(User::factory()->create())->post("/guide/badges/{$mine->id}")->assertForbidden();
        $this->actingAs($guide)->post("/guide/badges/{$mine->id}", ['message' => 'Please!'])->assertSessionHasNoErrors();
        $application = $guide->badgeApplications()->sole();

        $this->actingAs($other->user)->get('/agency')->assertOk()->assertDontSee($guide->name);
        $this->actingAs($other->user)->post("/agency/applications/{$application->id}", ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($guide)->post("/agency/applications/{$application->id}", ['decision' => 'approved'])->assertForbidden();
        $this->assertSame(0, $guide->badges()->count());

        $this->actingAs($mine->user)->get('/agency')->assertOk()->assertSee($guide->name);
        $this->actingAs($mine->user)->post("/agency/applications/{$application->id}", ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame(1, $guide->badges()->count());
        $this->get("/guides/{$guide->id}")->assertSee('Approved by Trusty Tours');

        // Only the agency that gave the badge can take it back.
        $badge = $guide->badges()->sole();
        $this->actingAs($other->user)->delete("/agency/badges/{$badge->id}")->assertForbidden();
        $this->actingAs($mine->user)->delete("/agency/badges/{$badge->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, $guide->badges()->count());
    }

    public function test_a_profile_photo_must_be_a_real_image_and_the_guide_terms_are_accepted_once(): void
    {
        $guide = $this->guide();
        $guide->guideProfile()->delete();
        $form = ['headline' => 'Hello', 'city_id' => $this->city()->id, 'languages' => ['English'], 'years_experience' => 2];

        $this->actingAs($guide)->put('/guide/profile', $form)->assertSessionHasErrors('guide_terms');
        $this->actingAs($guide)->put('/guide/profile', $form + ['guide_terms' => 1, 'photo' => UploadedFile::fake()->create('photo.jpg', 20, 'text/html')])->assertSessionHasErrors('photo');
        $this->actingAs($guide)->put('/guide/profile', $form + ['guide_terms' => 1, 'photo' => UploadedFile::fake()->image('me.png', 300, 300)])->assertSessionHasNoErrors();

        $this->assertNotNull($guide->guideProfile()->first()->terms_accepted_at);
        $this->assertTrue($guide->consents()->where('type', 'guide_terms')->exists());
        $this->get("/guides/{$guide->id}/photo")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($guide)->put('/guide/profile', $form)->assertSessionHasNoErrors();   // not asked again
    }
}
