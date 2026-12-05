<?php

namespace Tests\Feature;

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
            'type' => 'group', 'duration_minutes' => 150, 'price' => '24.50', 'max_group_size' => 8,
            'languages' => ['English'], 'tags' => [$this->tag('Food')->id], 'stops' => [$place->id], 'status' => 'published',
            'guide_id' => 999, // must be ignored: the owner always comes from the session
        ])->assertSessionHasNoErrors();

        $tour = Tour::sole();
        $this->assertSame($guide->id, $tour->guide_id);
        $this->assertSame(2450, $tour->price_cents);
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

        foreach (['/', '/?show=guides', '/?show=places', '/tours/1', '/places/1', '/login', '/register'] as $url) {
            $this->get($url)->assertOk();
        }

        $guide = User::where('email', 'guide@example.com')->sole();
        $this->get("/guides/{$guide->id}")->assertOk()->assertSee('Approved by Panonija Tours');
        foreach (['/guide/bookings', '/guide/tours', '/guide/tours/create', '/guide/tours/1/edit', '/guide/profile', '/my-data'] as $url) {
            $this->actingAs($guide)->get($url)->assertOk();
        }

        $tourist = User::where('email', 'tourist@example.com')->sole();
        $this->actingAs($tourist)->get('/home')->assertRedirect('/onboarding');
        foreach (['/onboarding', '/swipe', '/bookings', '/my-data', '/tours/2'] as $url) {
            $this->actingAs($tourist)->get($url)->assertOk();
        }
    }
}
