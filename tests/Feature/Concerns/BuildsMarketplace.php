<?php

namespace Tests\Feature\Concerns;

use App\Models\Booking;
use App\Models\City;
use App\Models\Country;
use App\Models\PointOfInterest;
use App\Models\Tag;
use App\Models\Tour;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Services\Booking\Deadlines;
use App\Services\Booking\TripService;
use App\Support\Party;

/** Small helpers to build test data without repeating ourselves. */
trait BuildsMarketplace
{
    protected function city(): City
    {
        return City::first() ?? Country::create(['name' => 'Serbia', 'code' => 'RS'])
            ->cities()->create(['name' => 'Novi Sad', 'lat' => 45.26, 'lng' => 19.83]);
    }

    protected function tag(string $name): Tag
    {
        return Tag::firstOrCreate(['slug' => strtolower($name)], ['name' => $name, 'emoji' => '⭐']);
    }

    protected function guide(): User
    {
        $guide = User::factory()->guide()->create();
        $guide->guideProfile()->create(['city_id' => $this->city()->id, 'headline' => 'Local guide', 'languages' => ['English'], 'years_experience' => 3]);

        return $guide;
    }

    /** @param  list<string>  $tags */
    protected function tour(?User $guide = null, string $type = 'private', array $tags = ['Food'], array $attributes = []): Tour
    {
        $tour = ($guide ?? $this->guide())->tours()->create($attributes + [
            'city_id' => $this->city()->id, 'title' => 'Test tour '.fake()->unique()->word(), 'description' => 'A walk.',
            'type' => $type, 'duration_minutes' => 120, 'price_cents' => 2000, 'max_adults' => 6, 'max_children' => 4, 'max_group_size' => 10,
            'languages' => ['English'], 'status' => 'published',
        ]);
        $tour->tags()->attach(array_map(fn (string $name) => $this->tag($name)->id, $tags));

        return $tour;
    }

    /** @param  list<string>  $tags */
    protected function place(array $tags = ['History']): PointOfInterest
    {
        $place = PointOfInterest::create(['city_id' => $this->city()->id, 'name' => 'Place '.fake()->unique()->word(), 'description' => 'Old.', 'lat' => 45.25, 'lng' => 19.86]);
        $place->tags()->attach(array_map(fn (string $name) => $this->tag($name)->id, $tags));

        return $place;
    }

    /** A private booking for two adults that starts in $hours hours. */
    protected function booking(?User $tourist = null, ?Tour $tour = null, int $hours = 72): Booking
    {
        return app(BookingService::class)->book($tourist ?? User::factory()->create(), $tour ?? $this->tour(), new Party(2), startsAt: now()->addHours($hours));
    }

    /** Both press "I've arrived" at the meeting point and the guide starts the tour. */
    protected function checkIn(Booking $booking): void
    {
        $this->travelTo($booking->starts_at->copy()->subMinutes(5));
        $trips = app(TripService::class);
        $trips->arrive($booking, $booking->tour->guide, $booking->meeting_lat, $booking->meeting_lng);
        $trips->arrive($booking, $booking->tourist, $booking->meeting_lat, $booking->meeting_lng);
        $trips->startByGuide($booking, $booking->tour->guide);
    }

    /** Let time pass and run the timers, like the scheduler would. */
    protected function afterSeconds(int $seconds): void
    {
        $this->travel($seconds)->seconds();
        app(Deadlines::class)->process();
    }
}
