<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Support\Money;

/**
 * Decides who gets how much when a booking ends, and tells the payment
 * gateway. Example with a €60 tour and the 10% service fee (tourist paid €66):
 *
 *   guide paid       → guide €60, platform €6
 *   tourist refunded → tourist €66 back
 *   split 25%        → tourist €16.50 back, guide €45, platform €4.50
 *
 * A payment can be settled exactly once. All methods must be called inside
 * Lifecycle::locked().
 */
class Settlement
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly Lifecycle $lifecycle,
    ) {}

    /** The guide gets the full tour price; the platform keeps the service fee. */
    public function payOutGuide(Booking $booking, string $why, ?User $actor = null): void
    {
        $this->lifecycle->move($booking, BookingStatus::PaidOut);
        $this->settle($booking, refundCents: 0, guideCents: $booking->price_cents);
        $this->lifecycle->log($booking, BookingEvent::PAID_OUT, $actor, ['why' => $why, 'guide' => Money::format($booking->price_cents)]);
    }

    /** The tourist gets everything back, including the service fee. */
    public function refundTourist(Booking $booking, string $why, ?User $actor = null): void
    {
        $this->lifecycle->move($booking, BookingStatus::Refunded);
        $this->settle($booking, refundCents: $booking->total_cents, guideCents: 0);
        $this->lifecycle->log($booking, BookingEvent::REFUNDED, $actor, ['why' => $why, 'tourist' => Money::format($booking->total_cents)]);
    }

    /** The tourist gets $refundPercent of what they paid; the guide the rest of the tour price. */
    public function split(Booking $booking, int $refundPercent, string $why, ?User $actor = null): void
    {
        if ($refundPercent < 1 || $refundPercent > 99) {
            throw new BookingException('A split must be between 1% and 99%.');
        }

        $refund = (int) round($booking->total_cents * $refundPercent / 100);
        $guide = (int) round($booking->price_cents * (100 - $refundPercent) / 100);

        $this->lifecycle->move($booking, BookingStatus::Partial);
        $this->settle($booking, $refund, $guide);
        $this->lifecycle->log($booking, BookingEvent::SPLIT, $actor, [
            'why' => $why, 'tourist' => Money::format($refund), 'guide' => Money::format($guide),
        ]);
    }

    /** Used for cancellations, where the booking is already "cancelled" and only the money is divided. */
    public function settle(Booking $booking, int $refundCents, int $guideCents): void
    {
        $payment = $booking->payment()->lockForUpdate()->firstOrFail();

        if ($payment->isSettled()) {
            throw new BookingException('This payment has already been settled.');
        }
        if ($refundCents < 0 || $guideCents < 0 || $refundCents + $guideCents > $payment->amount_cents) {
            throw new BookingException('The amounts do not add up.');
        }

        if ($refundCents > 0) {
            $this->gateway->refund($payment, $refundCents);
        }
        if ($guideCents > 0) {
            $this->gateway->transfer($payment, $guideCents);
        }

        $payment->update([
            'refunded_cents' => $refundCents,
            'transferred_cents' => $guideCents,
            'status' => 'settled',
            'settled_at' => now(),
        ]);
    }
}
