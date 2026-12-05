<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\ComplaintReason;
use App\Enums\UserRole;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Services\Booking\BookingService;
use App\Services\Booking\TripService;
use App\Services\Chat\ChatService;
use App\Services\DocumentVault;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\BuildsMarketplace;
use Tests\TestCase;

/** Who is allowed to do what – the rules an attacker would try to get around. */
class SecurityTest extends TestCase
{
    use BuildsMarketplace, RefreshDatabase;

    public function test_nobody_can_register_as_admin_or_agency(): void
    {
        foreach (['admin', 'agency'] as $role) {
            $this->post('/register', [
                'name' => 'Eve', 'email' => "eve-{$role}@example.com", 'role' => $role,
                'password' => 'Str0ngPassword', 'password_confirmation' => 'Str0ngPassword',
            ])->assertSessionHasErrors('role');
        }

        $this->assertSame(0, User::count());
    }

    public function test_registration_creates_a_tourist_and_rejects_weak_passwords(): void
    {
        $form = ['name' => 'Tina', 'email' => 'tina@example.com', 'role' => 'tourist', 'terms' => 1];

        $this->post('/register', $form + ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');

        $this->post('/register', $form + ['password' => 'Str0ngPassword', 'password_confirmation' => 'Str0ngPassword'])->assertRedirect('/home');
        $this->assertSame(UserRole::Tourist, User::sole()->role);
        $this->assertNotSame('Str0ngPassword', User::sole()->password); // stored hashed
    }

    public function test_role_cannot_be_changed_through_mass_assignment(): void
    {
        $user = User::factory()->create();

        try {
            $user->update(['role' => 'admin']);
        } catch (MassAssignmentException) {
            // In development the attempt fails loudly; in production it is silently ignored.
        }

        $this->assertSame(UserRole::Tourist, $user->fresh()->role);
    }

    public function test_guests_are_sent_to_login_and_tourists_cannot_open_guide_pages(): void
    {
        $this->get('/guide/tours')->assertRedirect('/login');
        $this->get('/bookings')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())->get('/guide/tours')->assertForbidden();
        $this->actingAs($this->guide())->get('/bookings')->assertForbidden();
    }

    public function test_a_guide_cannot_edit_another_guides_tour(): void
    {
        $tour = $this->tour();
        $attacker = $this->guide();

        $this->actingAs($attacker)->get("/guide/tours/{$tour->id}/edit")->assertForbidden();
        $this->actingAs($attacker)->put("/guide/tours/{$tour->id}", ['title' => 'Hacked'])->assertForbidden();
        $this->assertNotSame('Hacked', $tour->fresh()->title);
    }

    public function test_only_the_right_people_can_see_or_act_on_a_booking(): void
    {
        $booking = $this->booking();
        $strangerTourist = User::factory()->create();
        $strangerGuide = $this->guide();

        // Other people cannot open the booking, read its live status or cancel it.
        $this->actingAs($strangerTourist)->get("/bookings/{$booking->id}")->assertForbidden();
        $this->actingAs($strangerTourist)->getJson("/bookings/{$booking->id}/status")->assertForbidden();
        $this->actingAs($strangerTourist)->post("/bookings/{$booking->id}/cancel")->assertForbidden();
        $this->actingAs($strangerGuide)->get("/guide/bookings/{$booking->id}")->assertForbidden();
        $this->actingAs($strangerGuide)->post("/guide/bookings/{$booking->id}/cancel")->assertForbidden();

        // Only the guide of the tour can start it – not another guide, and not the tourist.
        $trips = app(TripService::class);
        $this->travelTo($booking->starts_at);
        $trips->arrive($booking, $booking->tour->guide, $booking->meeting_lat, $booking->meeting_lng);
        $trips->arrive($booking, $booking->tourist, $booking->meeting_lat, $booking->meeting_lng);
        $this->actingAs($strangerGuide)->post("/guide/bookings/{$booking->id}/arrive")->assertForbidden();
        $this->actingAs($strangerGuide)->post("/guide/bookings/{$booking->id}/start", ['force' => 1])->assertForbidden();
        $this->actingAs($booking->tourist)->post("/guide/bookings/{$booking->id}/start")->assertForbidden();
        $this->assertSame(BookingStatus::Booked, $booking->fresh()->status);

        // The check-out code is for the guide's eyes only – not even the tourist can fetch it.
        $trips->startByGuide($booking, $booking->tour->guide);
        $this->actingAs($strangerGuide)->getJson("/guide/bookings/{$booking->id}/code")->assertForbidden();
        $this->actingAs($strangerGuide)->get("/guide/bookings/{$booking->id}/qr.svg")->assertForbidden();
        $this->actingAs($booking->tourist)->getJson("/guide/bookings/{$booking->id}/code")->assertForbidden();
        $this->actingAs($booking->tour->guide)->get("/guide/bookings/{$booking->id}/qr.svg")->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

        $this->assertSame(BookingStatus::InProgress, $booking->fresh()->status);
    }

    public function test_only_admins_can_see_and_decide_disputes(): void
    {
        $booking = $this->booking();
        $this->checkIn($booking);
        app(TripService::class)->flagProblem($booking, $booking->tourist, ComplaintReason::Safety, null, null);
        $dispute = $booking->dispute;

        foreach ([$booking->tourist, $booking->tour->guide] as $user) {
            $this->actingAs($user)->get('/admin/disputes')->assertForbidden();
            $this->actingAs($user)->get("/admin/disputes/{$dispute->id}")->assertForbidden();
            $this->actingAs($user)->post("/admin/disputes/{$dispute->id}/decide", ['decision' => 'refunded', 'note' => 'mine!'])->assertForbidden();
        }

        $this->assertNull($dispute->fresh()->resolved_at);
    }

    public function test_the_demo_shortcut_does_not_exist_when_demo_mode_is_off(): void
    {
        $booking = $this->booking();

        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/demo-start")->assertNotFound();

        config(['booking.demo_mode' => true]);
        $this->actingAs(User::factory()->create())->post("/bookings/{$booking->id}/demo-start")->assertForbidden();
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/demo-start")->assertSessionHasNoErrors();
        $this->assertTrue($booking->fresh()->isCheckinOpen());
    }

    public function test_guessing_check_out_codes_is_rate_limited(): void
    {
        $booking = $this->booking();
        $this->checkIn($booking);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/check-out", ['code' => sprintf('%06d', $i)]);
        }

        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/check-out", ['code' => '123456'])->assertStatus(429);
    }

    public function test_draft_tours_are_hidden_from_everyone_but_their_guide(): void
    {
        $guide = $this->guide();
        $draft = $this->tour($guide, attributes: ['status' => 'draft']);

        $this->get("/tours/{$draft->id}")->assertForbidden();
        $this->actingAs($guide)->get("/tours/{$draft->id}")->assertOk();
        $this->get('/')->assertOk()->assertDontSee($draft->title);
    }

    public function test_user_text_is_escaped_and_security_headers_are_sent(): void
    {
        $tour = $this->tour(attributes: ['title' => '<script>alert(1)</script>']);

        $response = $this->get("/tours/{$tour->id}")->assertOk();

        $response->assertDontSee('<script>alert(1)</script>', escape: false);
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("script-src 'self';", $response->headers->get('Content-Security-Policy'));
    }

    public function test_rate_limits_are_separate_per_purpose(): void
    {
        $tourist = User::factory()->create();
        $tour = $this->tour();

        // Lots of swiping must not block booking…
        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($tourist)->getJson('/swipe/cards')->assertOk();
        }
        $booking = ['adults' => 1, 'date' => now()->addWeek()->toDateString(), 'time' => '10:00'];
        $this->actingAs($tourist)->post("/tours/{$tour->id}/bookings", $booking)->assertSessionHasNoErrors();

        // …but hammering the booking form is stopped.
        for ($i = 0; $i < 9; $i++) {
            $this->actingAs($tourist)->post("/tours/{$tour->id}/bookings", $booking);
        }
        $this->actingAs($tourist)->post("/tours/{$tour->id}/bookings", $booking)->assertStatus(429);
    }

    public function test_contact_details_are_only_shown_to_the_two_people_on_a_paid_booking(): void
    {
        $booking = $this->booking();
        $guide = $booking->tour->guide;

        // Public pages never show e-mail addresses.
        $this->get("/tours/{$booking->tour_id}")->assertDontSee($guide->email);
        $this->get("/guides/{$guide->id}")->assertDontSee($guide->email);

        $this->actingAs($booking->tourist)->get("/bookings/{$booking->id}")->assertSee($guide->email);
        $this->actingAs($guide)->get("/guide/bookings/{$booking->id}")->assertSee($booking->tourist->email);
    }

    public function test_account_deletion_needs_the_password_and_removes_personal_data(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/my-data', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertNotNull($user->fresh());

        $this->actingAs($user)->delete('/my-data', ['password' => 'password'])->assertRedirect('/');
        $this->assertNull($user->fresh());
        $this->assertGuest();
    }

    public function test_data_export_contains_only_the_users_own_data(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $json = $this->actingAs($user)->get('/my-data/export')->assertOk()->getContent();

        $this->assertStringContainsString($user->email, $json);
        $this->assertStringNotContainsString($other->email, $json);
        $this->assertStringNotContainsString('password', $json);
    }

    public function test_an_account_with_open_bookings_cannot_be_deleted_and_uploads_are_removed_with_the_account(): void
    {
        Storage::fake('local');
        $booking = $this->booking();
        $guide = $booking->tour->guide;
        $photo = app(DocumentVault::class)->storeContent('png-bytes', 'image/png', "profiles/{$guide->id}");
        $guide->guideProfile->forceFill(['photo' => $photo])->save();

        // The tourist's card is reserved for this booking: neither side can disappear now.
        foreach ([$booking->tourist, $guide] as $user) {
            $this->actingAs($user)->delete('/my-data', ['password' => 'password'])->assertSessionHasErrors('password');
        }
        $this->assertSame(2, User::whereIn('id', [$guide->id, $booking->tourist_id])->count());

        app(BookingService::class)->cancelByGuide($booking);
        $this->actingAs($guide)->delete('/my-data', ['password' => 'password'])->assertSessionHasNoErrors();
        $this->assertNull(User::find($guide->id));
        Storage::disk('local')->assertMissing($photo['path']);
    }

    public function test_new_accounts_from_one_address_are_limited(): void
    {
        $form = fn (int $n) => ['name' => 'Bot', 'email' => "bot{$n}@example.com", 'role' => 'tourist', 'terms' => 1, 'password' => 'Str0ngPassword', 'password_confirmation' => 'Str0ngPassword'];

        foreach (range(1, 5) as $n) {
            $this->post('/register', $form($n))->assertSessionHasNoErrors();
            $this->post('/logout');
        }
        $this->post('/register', $form(6))->assertSessionHasErrors('email');
        $this->assertSame(5, User::count());
    }

    public function test_booking_messages_go_only_to_the_two_people_on_the_booking(): void
    {
        $booking = $this->booking();
        $stranger = User::factory()->create();

        $this->actingAs($booking->tourist)->get('/messages')->assertOk()->assertSee('Booked: '.$booking->tour->title);
        $this->actingAs($booking->tour->guide)->get('/messages')->assertOk()->assertSee('New booking: '.$booking->tour->title);
        $this->actingAs($stranger)->get('/messages')->assertOk()->assertDontSee($booking->tour->title);
        $this->get('/logout');
    }

    // ───────── Found by the QA and penetration test (docs/qa-pentest-report.md) ─────────

    public function test_requests_for_a_foreign_host_name_are_refused(): void
    {
        // Links are built from the Host header, so only our own names may be used.
        $this->get('http://evil.example/login')->assertStatus(400);
        $this->get('http://localhost/login')->assertOk()->assertDontSee('evil.example');

        config(['app.trusted_hosts' => ['localhost', '192.168.1.20']]);
        $this->get('http://192.168.1.20/login')->assertOk();
    }

    public function test_one_address_cannot_try_a_password_on_many_accounts(): void
    {
        foreach (range(1, 20) as $n) {
            $this->post('/login', ['email' => "user{$n}@example.com", 'password' => 'Password1'])->assertSessionHasErrors();
        }

        $this->post('/login', ['email' => 'user21@example.com', 'password' => 'Password1'])->assertStatus(429);
    }

    public function test_ids_in_addresses_must_be_plain_numbers(): void
    {
        $tour = $this->tour();

        $this->get("/tours/{$tour->id}")->assertOk();
        foreach (["/tours/{$tour->id}abc", "/tours/{$tour->id}.0", "/tours/+{$tour->id}", "/guides/{$tour->guide_id}'", "/tours/{$tour->id}%20OR%201=1"] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_the_search_page_is_rate_limited(): void
    {
        foreach (range(1, 90) as $n) {
            $this->get('/?q=walk')->assertOk();
        }

        $this->get('/?q=walk')->assertStatus(429)->assertSee('Too many requests');
    }

    public function test_debug_pages_are_only_for_the_machine_the_app_runs_on(): void
    {
        // Even with APP_DEBUG left on, AppServiceProvider switches debug off for every other address.
        $this->assertTrue(AppServiceProvider::isThisMachine('127.0.0.1'));
        $this->assertTrue(AppServiceProvider::isThisMachine('::1'));
        foreach (['192.168.1.77', '10.0.0.5', '8.8.8.8', '127.0.0.1.evil', '', null] as $ip) {
            $this->assertFalse(AppServiceProvider::isThisMachine($ip));
        }
    }

    public function test_error_pages_are_our_own_and_show_no_technical_details(): void
    {
        config(['app.debug' => false]);

        $this->get('/tours/999999')->assertNotFound()->assertSee('Page not found')->assertDontSee('Stack trace')->assertDontSee('vendor/');
        $this->actingAs(User::factory()->create())->get('/admin/disputes')->assertForbidden()->assertSee('not for your account');
    }

    public function test_the_tourist_does_not_see_how_the_money_is_shared_and_a_double_report_is_refused_cleanly(): void
    {
        $booking = $this->booking();
        $this->checkIn($booking);
        $this->travelTo($booking->ends_at);
        app(TripService::class)->endByGuide($booking, $booking->tour->guide, null, null);
        $this->afterSeconds(73 * 3600);

        // Both see what was charged; only the guide sees the platform's fee.
        $this->actingAs($booking->tourist)->get("/bookings/{$booking->id}")->assertOk()->assertSee('Tourist charged')->assertDontSee('Platform fee');
        $this->actingAs($booking->tour->guide)->get("/guide/bookings/{$booking->id}")->assertOk()->assertSee('Platform fee');

        $report = ['reason' => 'other', 'description' => 'The guide was very rude to us.'];
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/report", $report)->assertSessionHasNoErrors();
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/report", $report)->assertStatus(422);
    }

    public function test_the_chat_feed_works_without_saying_what_the_page_already_has(): void
    {
        $booking = $this->booking();
        $chat = app(ChatService::class);
        $conversation = $chat->forBooking($booking);
        $chat->send($conversation, $booking->tourist, 'Hello!');

        $this->actingAs($booking->tour->guide)->getJson("/chats/{$conversation->id}/messages")->assertOk()->assertJsonCount(1, 'messages');
        $this->actingAs($booking->tour->guide)->getJson("/chats/{$conversation->id}/messages?after=abc")->assertStatus(422);
    }
}
