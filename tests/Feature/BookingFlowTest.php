<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsMarketplace;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use BuildsMarketplace, RefreshDatabase;

    /** The whole demo path: request → accept → pay → complete. */
    public function test_tourist_and_guide_can_agree_on_a_private_tour_and_pay(): void
    {
        $guide = $this->guide();
        $tourist = User::factory()->create();
        $tour = $this->tour($guide, attributes: ['price_cents' => 10000]);

        $this->actingAs($tourist)->post("/tours/{$tour->id}/bookings", [
            'people' => 2, 'date' => now()->addDays(3)->toDateString(), 'time' => '10:00', 'note' => 'Hello!',
        ])->assertRedirect('/bookings');

        $booking = Booking::sole();
        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame(10000, $booking->total_cents);
        $this->assertSame(1500, $booking->platform_fee_cents); // 15% commission

        // The tourist cannot pay before the guide accepts.
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/pay")->assertSessionHasErrors('booking');

        $this->actingAs($guide)->post("/guide/bookings/{$booking->id}/accept")->assertSessionHasNoErrors();
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/pay")->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->assertSame('held', $booking->payment->status);

        // Paying twice is impossible.
        $this->actingAs($tourist)->post("/bookings/{$booking->id}/pay")->assertSessionHasErrors('booking');
        $this->assertSame(1, $booking->payment()->count());

        // Money is released only after the tour has taken place.
        $this->actingAs($guide)->post("/guide/bookings/{$booking->id}/complete")->assertSessionHasErrors('booking');
        $this->travelTo($booking->starts_at->addHour());
        $this->actingAs($guide)->post("/guide/bookings/{$booking->id}/complete")->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);
        $this->assertSame('released', $booking->payment->fresh()->status);
    }

    public function test_a_group_tour_cannot_be_oversold(): void
    {
        $service = app(BookingService::class);
        $tour = $this->tour(type: 'group');
        $slot = $tour->slots()->create(['starts_at' => now()->addWeek(), 'capacity' => 4]);

        $first = $service->request(User::factory()->create(), $tour, 3, slot: $slot);
        $second = $service->request(User::factory()->create(), $tour, 3, slot: $slot);

        $service->accept($first);
        $this->assertSame(3, $slot->fresh()->booked);
        $this->assertSame(3 * 2000, $first->total_cents); // price is per person

        $this->expectException(BookingException::class);
        $service->accept($second);
    }

    public function test_cancelling_an_accepted_group_booking_frees_the_places(): void
    {
        $service = app(BookingService::class);
        $tour = $this->tour(type: 'group');
        $slot = $tour->slots()->create(['starts_at' => now()->addWeek(), 'capacity' => 4]);

        $booking = $service->accept($service->request(User::factory()->create(), $tour, 2, slot: $slot));
        $service->cancel($booking);

        $this->assertSame(0, $slot->fresh()->booked);
    }

    public function test_a_date_in_the_past_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/tours/'.$this->tour()->id.'/bookings', ['people' => 1, 'date' => now()->subDay()->toDateString(), 'time' => '10:00'])
            ->assertSessionHasErrors('booking');

        $this->assertSame(0, Booking::count());
    }

    public function test_a_slot_from_another_tour_cannot_be_used(): void
    {
        $tour = $this->tour(type: 'group');
        $foreignSlot = $this->tour(type: 'group')->slots()->create(['starts_at' => now()->addWeek(), 'capacity' => 4]);

        $this->actingAs(User::factory()->create())
            ->post("/tours/{$tour->id}/bookings", ['people' => 1, 'tour_slot_id' => $foreignSlot->id])
            ->assertSessionHasErrors('booking');
    }
}
