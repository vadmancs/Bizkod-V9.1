<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\GuideVerification;
use App\Models\PointOfInterest;
use App\Models\Tour;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsMarketplace;
use Tests\TestCase;

class GuideAndDiscoverTest extends TestCase
{
    use BuildsMarketplace, RefreshDatabase;

    public function test_a_guide_can_create_a_group_tour_and_add_a_date(): void
    {
        $guide = $this->guide();
        $place = $this->place();

        $this->actingAs($guide)->post('/guide/tours', [
            'title' => 'Evening food walk', 'description' => 'Six tastings.', 'city_id' => $this->city()->id,
            'type' => 'group', 'duration_minutes' => 150, 'price' => '24.50', 'max_adults' => 6, 'max_children' => 2,
            'languages' => ['English'], 'tags' => [$this->tag('Food')->id], 'stops' => [$place->id], 'status' => 'published',
            'guide_id' => 999, // must be ignored: the owner always comes from the session
        ])->assertSessionHasNoErrors();

        $tour = Tour::sole();
        $this->assertSame($guide->id, $tour->guide_id);
        $this->assertSame(2450, $tour->price_cents);
        $this->assertSame([6, 2, 8], [$tour->max_adults, $tour->max_children, $tour->max_group_size]);
        $this->assertTrue($tour->stops->first()->is($place));

        $this->actingAs($guide)->post("/guide/tours/{$tour->id}/slots", [
            'starts_at' => now()->addDays(4)->format('Y-m-d\TH:i'), 'capacity' => 8,
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, $tour->slots()->count());

        $this->get('/')->assertSee('Evening food walk');
    }

    public function test_discover_filters_work(): void
    {
        $guide = $this->guide();
        $guide->update(['name' => 'Jelena Ilić']);   // a fixed name: the search below also looks at guide names
        $cheap = $this->tour($guide, type: 'group', tags: ['Wine'], attributes: ['price_cents' => 1500, 'title' => 'Cheap wine walk']);
        $pricey = $this->tour($guide, tags: ['Art'], attributes: ['price_cents' => 9000, 'title' => 'Private art day', 'languages' => ['Hungarian']]);

        $this->get('/?max_price=20')->assertSee($cheap->title)->assertDontSee($pricey->title);
        $this->get('/?type=private')->assertSee($pricey->title)->assertDontSee($cheap->title);
        $this->get('/?language=Hungarian')->assertSee($pricey->title)->assertDontSee($cheap->title);
        $this->get('/?tags[]='.$this->tag('Wine')->id)->assertSee($cheap->title)->assertDontSee($pricey->title);
        $this->get('/?q=art')->assertSee($pricey->title)->assertDontSee($cheap->title);
        $this->get('/?cities[]=9999')->assertDontSee($cheap->title);

        // Invalid filter values are rejected, not passed to the database.
        $this->get('/?max_price=abc')->assertSessionHasErrors('max_price');
        $this->get('/?type=anything')->assertSessionHasErrors('type');
    }

    public function test_the_demo_data_seeds_and_every_main_page_renders(): void
    {
        $this->seed(DemoSeeder::class);

        // Look the ids up: on MySQL they do not restart at 1 for every test.
        $tourId = Tour::min('id');
        $placeId = PointOfInterest::min('id');

        foreach (['/', '/?page=3', '/?show=guides', '/?show=places&page=2', "/tours/{$tourId}", "/places/{$placeId}", '/login', '/register'] as $url) {
            $this->get($url)->assertOk();
        }

        $guide = User::where('email', 'guide@example.com')->sole();
        $this->get("/guides/{$guide->id}")->assertOk()->assertSee('Approved by Panonija Tours');
        $this->actingAs($guide)->get('/home')->assertRedirect('/guide/calendar');
        $tomorrow = today()->addDay()->toDateString();
        foreach (['/guide/calendar', "/guide/calendar?day={$tomorrow}", '/guide/calendar?month='.now()->addMonth()->format('Y-m'), '/guide/bookings', '/guide/tours', '/guide/tours/create',
            "/guide/tours/{$tourId}/edit", '/guide/profile', '/guide/payout', '/guide/verification', '/messages', '/my-data', '/terms'] as $url) {
            $this->actingAs($guide)->get($url)->assertOk();
        }
        foreach (['/chats', '/guide/reviews', "/guide/calendar/print?day={$tomorrow}", '/credits'] as $url) {
            $this->actingAs($guide)->get($url)->assertOk();
        }
        // Her chats: a private one on a booking and the group chat of tomorrow's group tour. Every thread opens.
        $this->actingAs($guide)->get('/chats')->assertSee('Group: Old Town Bites')->assertSee('Private');
        foreach (Conversation::where('guide_id', $guide->id)->get() as $conversation) {
            $this->actingAs($guide)->get("/chats/{$conversation->id}")->assertOk();
        }
        $this->actingAs($guide)->get('/guide/reviews')->assertSee('Change my answer');

        // Tomorrow she has a private breakfast and a group walk: the agenda shows both and the way between them.
        $this->actingAs($guide)->get("/guide/calendar?day={$tomorrow}")->assertSee('Novi Sad Market Breakfast')->assertSee('Old Town Bites')->assertSee('Where to go next');

        // Guides in every stage of verification open their verification page.
        foreach (User::whereIn('email', ['petar@example.com', 'sara@example.com', 'nikola@example.com', 'ivana@example.com', 'marko@example.com', 'tamara@example.com', 'emese@example.com', 'dusan@example.com'])->get() as $applicant) {
            $this->actingAs($applicant)->get('/guide/verification')->assertOk();
        }

        // Every booking in every state renders for its tourist and its guide.
        foreach (Booking::with(['tourist', 'tour.guide'])->get()->unique('status') as $booking) {
            $this->actingAs($booking->tourist)->get("/bookings/{$booking->id}")->assertOk();
            $this->actingAs($booking->tour->guide)->get("/guide/bookings/{$booking->id}")->assertOk();
        }
        $this->assertCount(6, Booking::distinct()->pluck('status'));

        $admin = User::where('email', 'admin@example.com')->sole();
        $this->actingAs($admin)->get('/home')->assertRedirect('/review/applications');
        foreach (['/review/applications', '/review/applications?status=call_booked', '/review/calls', '/review/monitoring', '/review/audit'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        foreach (GuideVerification::whereIn('status', ['call_booked', 'needs_resubmission', 'rejected', 'suspended', 'verified', 'licence_expired'])->get()->unique('status') as $application) {
            $this->actingAs($admin)->get("/review/applications/{$application->id}")->assertOk();
        }
        $this->actingAs($admin)->get('/review/monitoring')->assertSee('Emese Tóth')->assertSee('Luka Marković');

        $agency = User::where('email', 'agency@example.com')->sole();
        $this->actingAs($agency)->get('/home')->assertRedirect('/agency');
        $this->actingAs($agency)->get('/agency')->assertOk()->assertSee('Stefan Ilić');
        $this->actingAs($agency)->get('/review/applications')->assertOk()->assertSee('Petar Vasić')->assertDontSee('Bence Farkas');   // Subotica is not their city

        $this->actingAs($admin)->get('/admin/disputes')->assertOk()->assertSee('Needs a person now');
        foreach (Dispute::all() as $dispute) {
            $this->actingAs($admin)->get("/admin/disputes/{$dispute->id}")->assertOk();
        }

        $tourist = User::where('email', 'tourist@example.com')->sole();
        $this->actingAs($tourist)->get('/home')->assertRedirect('/onboarding');
        foreach (['/onboarding', '/swipe', '/bookings', '/my-data', '/tours/'.($tourId + 1)] as $url) {
            $this->actingAs($tourist)->get($url)->assertOk();
        }
    }

    public function test_tour_stops_are_saved_in_the_order_picked_on_the_map(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide);
        [$a, $b, $c] = [$this->place(), $this->place(), $this->place()];
        $form = [
            'title' => 'Walk', 'description' => 'A walk.', 'city_id' => $tour->city_id, 'type' => 'private', 'duration_minutes' => 120,
            'price' => 20, 'max_adults' => 4, 'max_children' => 0, 'languages' => ['English'], 'tags' => [$this->tag('Food')->id], 'status' => 'published',
        ];

        // The edit page gives the map script every place and the current choice.
        $this->actingAs($guide)->get("/guide/tours/{$tour->id}/edit")->assertOk()->assertSee('id="stop-picker"', false)->assertSee($a->name);

        $this->actingAs($guide)->put("/guide/tours/{$tour->id}", $form + ['stops' => [$c->id, $a->id, $b->id]])->assertSessionHasNoErrors();
        $this->assertSame([$c->id, $a->id, $b->id], $tour->stops()->pluck('points_of_interest.id')->all());
        $this->assertSame($c->name, $tour->fresh()->meetingPoint()['name']);

        // The same place twice, or a place that does not exist, is refused.
        $this->actingAs($guide)->put("/guide/tours/{$tour->id}", $form + ['stops' => [$a->id, $a->id]])->assertSessionHasErrors('stops.0');
        $this->actingAs($guide)->put("/guide/tours/{$tour->id}", $form + ['stops' => [999999]])->assertSessionHasErrors('stops.0');

        // Removing every stop on the map sends no stops at all.
        $this->actingAs($guide)->put("/guide/tours/{$tour->id}", $form)->assertSessionHasNoErrors();
        $this->assertSame(0, $tour->stops()->count());
    }
}
