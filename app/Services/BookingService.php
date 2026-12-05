<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InteractionAction;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Tour;
use App\Models\TourSlot;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * The booking state machine. All status changes go through here, inside a
 * database transaction with row locks, so two requests at the same moment
 * cannot oversell a group tour or pay a booking twice.
 *
 *   pending ──accept──▶ accepted ──pay──▶ paid ──complete──▶ completed
 *      │                   │
 *      ├─decline▶ declined └─cancel▶ cancelled
 *      └─cancel─▶ cancelled
 */
class BookingService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly RecommendationService $recommendations,
    ) {}

    /**
     * A tourist asks for a tour. Group tours need a slot; private tours a date and time.
     */
    public function request(User $tourist, Tour $tour, int $people, ?TourSlot $slot = null, ?CarbonInterface $startsAt = null, ?string $note = null): Booking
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

        if ($tour->isGroup()) {
            if ($slot === null || $slot->tour_id !== $tour->id) {
                throw new BookingException('Please choose one of the available dates.');
            }
            if ($slot->remaining() < $people) {
                throw new BookingException("Only {$slot->remaining()} places are left on that date.");
            }
            $startsAt = $slot->starts_at;
            $total = $tour->price_cents * $people;
        } else {
            $slot = null;
            $total = $tour->price_cents;
        }

        if ($startsAt === null || $startsAt->isPast()) {
            throw new BookingException('Please choose a date and time in the future.');
        }

        $booking = Booking::create([
            'tourist_id' => $tourist->id,
            'tour_id' => $tour->id,
            'tour_slot_id' => $slot?->id,
            'starts_at' => $startsAt,
            'people' => $people,
            'total_cents' => $total,
            'platform_fee_cents' => (int) round($total * config('marketplace.platform_fee_rate')),
            'status' => BookingStatus::Pending,
            'note' => $note,
        ]);

        $this->recommendations->record($tourist, $tour, InteractionAction::Book);

        return $booking;
    }

    /** The guide says yes. For group tours this is when the places are reserved. */
    public function accept(Booking $booking): Booking
    {
        return $this->change($booking, BookingStatus::Accepted, function (Booking $booking) {
            if ($booking->tour_slot_id === null) {
                return;
            }

            $slot = TourSlot::whereKey($booking->tour_slot_id)->lockForUpdate()->firstOrFail();
            if ($slot->remaining() < $booking->people) {
                throw new BookingException('There are not enough free places left on that date.');
            }
            $slot->increment('booked', $booking->people);
        });
    }

    public function decline(Booking $booking): Booking
    {
        return $this->change($booking, BookingStatus::Declined);
    }

    /** The tourist cancels before paying. Reserved places are given back. */
    public function cancel(Booking $booking): Booking
    {
        return $this->change($booking, BookingStatus::Cancelled, function (Booking $booking, BookingStatus $from) {
            if ($from === BookingStatus::Accepted && $booking->tour_slot_id !== null) {
                TourSlot::whereKey($booking->tour_slot_id)->lockForUpdate()->firstOrFail()
                    ->decrement('booked', $booking->people);
            }
        });
    }

    /** The tourist pays. The platform holds the money until the tour is done. */
    public function pay(Booking $booking): Booking
    {
        return $this->change($booking, BookingStatus::Paid, function (Booking $booking) {
            $booking->payment()->create([
                'amount_cents' => $booking->total_cents,
                'fee_cents' => $booking->platform_fee_cents,
                'status' => 'held',
                'gateway' => $this->gateway->name(),
                'reference' => $this->gateway->charge($booking),
            ]);
        });
    }

    /** After the tour: the money is released to the guide, minus the platform fee. */
    public function complete(Booking $booking): Booking
    {
        return $this->change($booking, BookingStatus::Completed, function (Booking $booking) {
            if ($booking->starts_at->isFuture()) {
                throw new BookingException('A tour can only be marked as completed after it has started.');
            }

            $payment = $booking->payment()->lockForUpdate()->firstOrFail();
            $this->gateway->release($payment);
            $payment->update(['status' => 'released']);
        });
    }

    /**
     * Move a booking to a new status if the state machine allows it.
     *
     * @param  (callable(Booking, BookingStatus): void)|null  $sideEffects  runs inside the same transaction
     */
    private function change(Booking $booking, BookingStatus $to, ?callable $sideEffects = null): Booking
    {
        return DB::transaction(function () use ($booking, $to, $sideEffects) {
            // Re-read with a lock: the status may have changed since the page was loaded.
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw new BookingException("This booking is \"{$from->label()}\" and can no longer be changed that way.");
            }

            if ($sideEffects !== null) {
                $sideEffects($locked, $from);
            }

            $locked->update(['status' => $to]);

            return $locked;
        });
    }
}
