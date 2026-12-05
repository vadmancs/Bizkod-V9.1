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
use App\Support\Party;
use App\Support\Pricing;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Booking a fixed tour (booked at once, charged after the tour) and cancelling before it starts.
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
     * The price, shown to the tourist before booking. Every tour price is per
     * adult; children get the child discount and babies are free. There is no
     * fee on top: the platform's fee is paid by the guide.
     *
     * @return array{adult: int, child: int, price: int, fee: int} fee = what the guide pays if everybody comes
     */
    public function quote(Tour $tour, Party $party): array
    {
        return [
            'adult' => $tour->price_cents,
            'child' => Pricing::childPrice($tour->price_cents),
            'price' => Pricing::price($tour->price_cents, $party->adults, $party->children),
            'fee' => Pricing::fee($tour->price_cents, $party->adults, $party->children),
        ];
    }

    /**
     * Book in one step. The price is reserved on the tourist's card but not
     * charged – that happens when the tour is done (see Settlement).
     * If anything fails nothing is stored and the time stays free.
     * Group tours need a slot; private tours a start time.
     */
    public function book(User $tourist, Tour $tour, Party $party, ?TourSlot $slot = null, ?CarbonInterface $startsAt = null, ?string $note = null): Booking
    {
        if (! $tour->isLive()) {
            throw new BookingException('This tour is not available.');
        }
        if ($tour->guide_id === $tourist->id) {
            throw new BookingException('You cannot book your own tour.');
        }
        $this->expectPartyFits($tour, $party);
        if ($tour->guide->recentGuideCancellations() >= config('booking.guide_cancellation_limit.count')) {
            throw new BookingException('This guide cannot take new bookings at the moment.');
        }
        if ($tour->isGroup() && ($slot === null || $slot->tour_id !== $tour->id)) {
            throw new BookingException('Please choose one of the available dates.');
        }

        $booking = DB::transaction(function () use ($tourist, $tour, $party, $slot, $startsAt, $note) {
            // One booking at a time per guide and per tourist. Without these two row locks, two
            // requests at the same moment could both pass the "is this time still free?" checks
            // below and book the same guide (or the same tourist) twice. Always guide first, then
            // tourist, so two bookings can never wait for each other.
            User::whereKey($tour->guide_id)->lockForUpdate()->first();
            User::whereKey($tourist->id)->lockForUpdate()->first();

            if ($tour->isGroup()) {
                // Lock the date so two people cannot take the last place at the same moment.
                $slot = TourSlot::whereKey($slot->id)->lockForUpdate()->firstOrFail();
                $this->expectRoomOnDate($tour, $slot, $party);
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
            if (! $tour->isGroup()) {
                $this->expectGuideWorks($tour->guide, $startsAt, $endsAt);
            }
            if (! $tour->isGroup() && $this->overlaps(Booking::whereRelation('tour', 'guide_id', $tour->guide_id), $startsAt, $endsAt)) {
                throw new BookingException('The guide is already booked at that time. Please pick another time.');
            }

            $quote = $this->quote($tour, $party);
            $meeting = $tour->meetingPoint();

            $booking = Booking::create([
                'tourist_id' => $tourist->id,
                'tour_id' => $tour->id,
                'tour_slot_id' => $slot?->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'adults' => $party->adults,
                'children' => $party->children,
                'babies' => $party->babies,
                'people' => $party->people(),
                'unit_price_cents' => $quote['adult'],
                'price_cents' => $quote['price'],
                'platform_fee_cents' => 0,   // known when the tour is done
                'status' => BookingStatus::Booked,
                'meeting_name' => $meeting['name'],
                'meeting_lat' => $meeting['lat'],
                'meeting_lng' => $meeting['lng'],
                'note' => $note,
            ]);

            // Reserve the price on the card. It is charged only when the tour is done.
            $booking->payment()->create([
                'amount_cents' => $booking->price_cents,
                'status' => 'authorized',
                'gateway' => $this->gateway->name(),
                'reference' => $this->gateway->authorize($booking, $booking->price_cents),
            ]);

            // Babies do not take a place.
            $slot?->increment('booked', $party->seats());
            $this->lifecycle->log($booking, BookingEvent::BOOKED, $tourist, ['party' => $party->label(), 'reserved' => Money::format($booking->price_cents)]);

            return $booking;
        });

        $this->recommendations->record($tourist, $tour, InteractionAction::Book);

        return $booking;
    }

    /** A private tour has to fit into the guide's working hours and must not be on a day off. */
    private function expectGuideWorks(User $guide, CarbonInterface $startsAt, CarbonInterface $endsAt): void
    {
        $hours = $guide->availabilities()->where('weekday', $startsAt->dayOfWeekIso)->first();

        if ($hours === null || $guide->daysOff()->whereDate('day', $startsAt)->exists()) {
            throw new BookingException('The guide does not work on that day. Please pick another day.');
        }
        if ($startsAt->format('H:i') < $hours->starts || ! $endsAt->isSameDay($startsAt) || $endsAt->format('H:i') > $hours->ends) {
            throw new BookingException("On that day the guide works from {$hours->starts} to {$hours->ends}. This tour does not fit into that time.");
        }
    }

    /** The guide's limits for one party: so many adults, so many children. */
    private function expectPartyFits(Tour $tour, Party $party): void
    {
        if ($party->adults < 1) {
            throw new BookingException('At least one adult has to come.');
        }
        if ($party->children < 0 || $party->babies < 0 || $party->babies > config('booking.max_babies')) {
            throw new BookingException('Please check the number of children and babies.');
        }
        if ($party->adults > $tour->max_adults) {
            throw new BookingException("This tour takes at most {$tour->max_adults} ".($tour->max_adults === 1 ? 'adult' : 'adults').'.');
        }
        if ($party->children > $tour->max_children) {
            throw new BookingException($tour->max_children === 0
                ? 'This tour is for adults only.'
                : "This tour takes at most {$tour->max_children} ".($tour->max_children === 1 ? 'child' : 'children').'.');
        }
    }

    /** On a group date the limits count for everybody who booked that date together. */
    private function expectRoomOnDate(Tour $tour, TourSlot $slot, Party $party): void
    {
        if ($slot->remaining() < $party->seats()) {
            throw new BookingException("Only {$slot->remaining()} places are left on that date.");
        }

        $taken = Booking::where('tour_slot_id', $slot->id)->where('status', '!=', BookingStatus::Cancelled)
            ->selectRaw('COALESCE(SUM(adults), 0) AS adults, COALESCE(SUM(children), 0) AS children')->toBase()->first();

        if ($taken->adults + $party->adults > $tour->max_adults) {
            throw new BookingException('Places left for adults on that date: '.max(0, $tour->max_adults - $taken->adults).'.');
        }
        if ($taken->children + $party->children > $tour->max_children) {
            throw new BookingException('Places left for children on that date: '.max(0, $tour->max_children - $taken->children).'.');
        }
    }

    /**
     * What happens if the tourist cancels right now. Nothing was charged yet,
     * so "refund" is the part of the reservation that is released and "guide"
     * is the cancellation fee that is charged and goes to the guide.
     *
     * @return array{refund: int, guide: int, rule: string}
     */
    public function cancellationQuote(Booking $booking): array
    {
        $hours = now()->diffInMinutes($booking->starts_at, absolute: false) / 60;
        $half = intdiv($booking->price_cents, 2);

        return match (true) {
            $hours >= config('booking.full_refund_hours') => [
                'refund' => $booking->price_cents, 'guide' => 0,
                'rule' => 'More than '.config('booking.full_refund_hours').' hours before the start: cancelling is free. Nothing is charged.',
            ],
            $hours >= config('booking.half_refund_hours') => [
                'refund' => $half, 'guide' => $booking->price_cents - $half,
                'rule' => config('booking.half_refund_hours').'–'.config('booking.full_refund_hours').' hours before the start: half of the price is charged and goes to the guide.',
            ],
            default => [
                'refund' => 0, 'guide' => $booking->price_cents,
                'rule' => 'Less than '.config('booking.half_refund_hours').' hours before the start: the full price is charged. The guide kept this time free for you.',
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

            $this->cancel($booking, 'guide', $booking->price_cents, 0);
        });
    }

    private function cancel(Booking $booking, string $by, int $releaseCents, int $guideCents): void
    {
        $this->lifecycle->move($booking, BookingStatus::Cancelled, ['cancelled_by' => $by, 'cancelled_at' => now()]);
        $this->settlement->settle($booking, $releaseCents, $guideCents);

        if ($booking->tour_slot_id !== null) {
            TourSlot::whereKey($booking->tour_slot_id)->lockForUpdate()->first()?->decrement('booked', $booking->party()->seats());
        }

        $this->lifecycle->log($booking, BookingEvent::CANCELLED, $by === 'tourist' ? $booking->tourist : $booking->tour->guide, [
            'by' => $by, 'tourist charged' => Money::format($booking->price_cents - $releaseCents), 'guide' => Money::format($guideCents),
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
