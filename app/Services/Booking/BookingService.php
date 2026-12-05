<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Enums\InteractionAction;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Tour;
use App\Models\TourSlot;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Services\RecommendationService;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Booking a fixed tour (pay at once, booked at once) and cancelling before it starts.
 */
class BookingService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly Lifecycle $lifecycle,
        private readonly Settlement $settlement,
        private readonly RecommendationService $recommendations,
    ) {}

    /**
     * The full price, shown to the tourist before paying.
     * Group tour: price per person. Private tour: one price for the whole party.
     *
     * @return array{price: int, fee: int, total: int}
     */
    public function quote(Tour $tour, int $people): array
    {
        $price = $tour->isGroup() ? $tour->price_cents * $people : $tour->price_cents;
        $fee = (int) round($price * config('booking.service_fee_rate'));

        return ['price' => $price, 'fee' => $fee, 'total' => $price + $fee];
    }

    /**
     * Book and pay in one step. If anything fails nothing is stored and the time stays free.
     * Group tours need a slot; private tours a start time.
     */
    public function book(User $tourist, Tour $tour, int $people, ?TourSlot $slot = null, ?CarbonInterface $startsAt = null, ?string $note = null): Booking
    {
        if (! $tour->isPublished()) {
            throw new BookingException('This tour is not available.');
        }
        if ($tour->guide_id === $tourist->id) {
            throw new BookingException('You cannot book your own tour.');
        }
        if ($people < 1 || $people > $tour->max_group_size) {
            throw new BookingException("This tour takes 1–{$tour->max_group_size} people.");
        }
        if ($tour->guide->recentGuideCancellations() >= config('booking.guide_cancellation_limit.count')) {
            throw new BookingException('This guide cannot take new bookings at the moment.');
        }
        if ($tour->isGroup() && ($slot === null || $slot->tour_id !== $tour->id)) {
            throw new BookingException('Please choose one of the available dates.');
        }

        $booking = DB::transaction(function () use ($tourist, $tour, $people, $slot, $startsAt, $note) {
            if ($tour->isGroup()) {
                // Lock the date so two people cannot take the last place at the same moment.
                $slot = TourSlot::whereKey($slot->id)->lockForUpdate()->firstOrFail();
                if ($slot->remaining() < $people) {
                    throw new BookingException("Only {$slot->remaining()} places are left on that date.");
                }
                $startsAt = $slot->starts_at;
            }

            if ($startsAt === null || $startsAt->isPast()) {
                throw new BookingException('Please choose a date and time in the future.');
            }
            if ($startsAt->greaterThan(now()->addDays(config('booking.max_days_ahead')))) {
                throw new BookingException('Tours can be booked at most '.config('booking.max_days_ahead').' days ahead.');
            }

            $endsAt = $startsAt->copy()->addMinutes($tour->duration_minutes);

            if ($this->overlaps(Booking::where('tourist_id', $tourist->id), $startsAt, $endsAt)) {
                throw new BookingException('You already have a tour booked at that time.');
            }
            if (! $tour->isGroup() && $this->overlaps(Booking::whereRelation('tour', 'guide_id', $tour->guide_id), $startsAt, $endsAt)) {
                throw new BookingException('The guide is already booked at that time. Please pick another time.');
            }

            $quote = $this->quote($tour, $people);
            $meeting = $tour->meetingPoint();

            $booking = Booking::create([
                'tourist_id' => $tourist->id,
                'tour_id' => $tour->id,
                'tour_slot_id' => $slot?->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'people' => $people,
                'price_cents' => $quote['price'],
                'service_fee_cents' => $quote['fee'],
                'total_cents' => $quote['total'],
                'status' => BookingStatus::Booked,
                'meeting_name' => $meeting['name'],
                'meeting_lat' => $meeting['lat'],
                'meeting_lng' => $meeting['lng'],
                'note' => $note,
            ]);

            // Charge now. (A card "hold" would expire after 7–30 days, too short for tours booked weeks ahead.)
            $booking->payment()->create([
                'amount_cents' => $booking->total_cents,
                'status' => 'held',
                'gateway' => $this->gateway->name(),
                'reference' => $this->gateway->charge($booking),
            ]);

            $slot?->increment('booked', $people);
            $this->lifecycle->log($booking, BookingEvent::BOOKED, $tourist);

            return $booking;
        });

        $this->recommendations->record($tourist, $tour, InteractionAction::Book);

        return $booking;
    }

    /**
     * What the tourist would get back if they cancelled right now.
     *
     * @return array{refund: int, guide: int, rule: string}
     */
    public function cancellationQuote(Booking $booking): array
    {
        $hours = now()->diffInMinutes($booking->starts_at, absolute: false) / 60;

        return match (true) {
            $hours >= config('booking.full_refund_hours') => [
                'refund' => $booking->total_cents, 'guide' => 0,
                'rule' => 'More than '.config('booking.full_refund_hours').' hours before the start: full refund, including the service fee.',
            ],
            $hours >= config('booking.half_refund_hours') => [
                'refund' => intdiv($booking->price_cents, 2), 'guide' => $booking->price_cents - intdiv($booking->price_cents, 2),
                'rule' => config('booking.half_refund_hours').'–'.config('booking.full_refund_hours').' hours before the start: half of the tour price back. The service fee is not refunded.',
            ],
            default => [
                'refund' => 0, 'guide' => $booking->price_cents,
                'rule' => 'Less than '.config('booking.half_refund_hours').' hours before the start: no refund. The guide kept this time free for you.',
            ],
        };
    }

    public function cancelByTourist(Booking $booking): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) {
            $this->expectNotStarted($booking);
            $quote = $this->cancellationQuote($booking);

            $this->cancel($booking, 'tourist', $quote['refund'], $quote['guide']);
        });
    }

    /** A guide who cancels always costs the tourist nothing – and it counts against the guide. */
    public function cancelByGuide(Booking $booking): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) {
            $this->expectNotStarted($booking);

            $this->cancel($booking, 'guide', $booking->total_cents, 0);
        });
    }

    private function cancel(Booking $booking, string $by, int $refundCents, int $guideCents): void
    {
        $this->lifecycle->move($booking, BookingStatus::Cancelled, ['cancelled_by' => $by, 'cancelled_at' => now()]);
        $this->settlement->settle($booking, $refundCents, $guideCents);

        if ($booking->tour_slot_id !== null) {
            TourSlot::whereKey($booking->tour_slot_id)->lockForUpdate()->first()?->decrement('booked', $booking->people);
        }

        $this->lifecycle->log($booking, BookingEvent::CANCELLED, $by === 'tourist' ? $booking->tourist : $booking->tour->guide, [
            'by' => $by, 'tourist' => Money::format($refundCents), 'guide' => Money::format($guideCents),
        ]);
    }

    private function expectNotStarted(Booking $booking): void
    {
        $this->lifecycle->expect($booking, BookingStatus::Booked);

        if ($booking->starts_at->isPast()) {
            throw new BookingException('The start time has passed, so the booking can no longer be cancelled.');
        }
    }

    /** Is there an active booking in this query that overlaps the given time? */
    private function overlaps($query, CarbonInterface $startsAt, CarbonInterface $endsAt): bool
    {
        return $query
            ->whereIn('status', [BookingStatus::Booked, BookingStatus::InProgress])
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();
    }
}
