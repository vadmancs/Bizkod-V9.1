<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $form = ['name' => 'Tina', 'email' => 'tina@example.com', 'role' => 'tourist'];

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
        $this->actingAs($this->guide())->get('/swipe')->assertForbidden();
    }

    public function test_a_guide_cannot_edit_another_guides_tour(): void
    {
        $tour = $this->tour();
        $attacker = $this->guide();

        $this->actingAs($attacker)->get("/guide/tours/{$tour->id}/edit")->assertForbidden();
        $this->actingAs($attacker)->put("/guide/tours/{$tour->id}", ['title' => 'Hacked'])->assertForbidden();
        $this->assertNotSame('Hacked', $tour->fresh()->title);
    }

    public function test_only_the_right_people_can_act_on_a_booking(): void
    {
        $tour = $this->tour();
        $booking = app(BookingService::class)->request(User::factory()->create(), $tour, 1, startsAt: now()->addWeek());

        // Another guide cannot accept it; another tourist cannot cancel or pay it.
        $this->actingAs($this->guide())->post("/guide/bookings/{$booking->id}/accept")->assertForbidden();
        $this->actingAs(User::factory()->create())->post("/bookings/{$booking->id}/cancel")->assertForbidden();
        $this->actingAs(User::factory()->create())->post("/bookings/{$booking->id}/pay")->assertForbidden();

        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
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
        $booking = ['people' => 1, 'date' => now()->addWeek()->toDateString(), 'time' => '10:00'];
        $this->actingAs($tourist)->post("/tours/{$tour->id}/bookings", $booking)->assertRedirect('/bookings');

        // …but hammering the booking form is stopped.
        for ($i = 0; $i < 9; $i++) {
            $this->actingAs($tourist)->post("/tours/{$tour->id}/bookings", $booking);
        }
        $this->actingAs($tourist)->post("/tours/{$tour->id}/bookings", $booking)->assertStatus(429);
    }

    public function test_contact_details_are_hidden_until_the_booking_is_paid(): void
    {
        $guide = $this->guide();
        $tourist = User::factory()->create();
        $service = app(BookingService::class);
        $booking = $service->accept($service->request($tourist, $this->tour($guide), 1, startsAt: now()->addWeek()));

        $this->actingAs($tourist)->get('/bookings')->assertDontSee($guide->email);
        $this->actingAs($guide)->get('/guide/bookings')->assertDontSee($tourist->email);

        $service->pay($booking);

        $this->actingAs($tourist)->get('/bookings')->assertSee($guide->email);
        $this->actingAs($guide)->get('/guide/bookings')->assertSee($tourist->email);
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
}
