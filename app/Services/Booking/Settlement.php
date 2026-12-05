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
 * Decides who gets how much when a booking ends, and tells the payment gateway.
 *
 * Nothing is charged at booking – the amount is only reserved on the tourist's
 * card. Here, at the end, it is charged ("captured") or given back ("released").
 * The platform's fee is 10% of the price of the people who really came, and
 * the guide pays it out of the payout.
 *
 * Example: 2 adults + 1 child on a €40 tour = €100 reserved.
 *
 *   everybody came       → tourist charged €100, platform €10, guide €90
 *   one adult stayed home→ tourist charged €100 (the place was kept), platform €6, guide €94
 *   tourist never came   → tourist charged €100, platform €0, guide €100
 *   guide never came     → tourist charged €0, reservation released
 *   split, 25% back      → tourist charged €75, platform €7.50, guide €67.50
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

    /** The tourist is charged the full price; the guide gets it minus the fee for the people who came. */
    public function payOutGuide(Booking $booking, string $why, ?User $actor = null): void
    {
        $fee = $booking->attendedFeeCents();
        $guide = $booking->price_cents - $fee;

        $this->lifecycle->move($booking, BookingStatus::PaidOut);
        $this->settle($booking, releaseCents: 0, guideCents: $guide);
        $this->lifecycle->log($booking, BookingEvent::PAID_OUT, $actor, [
            'why' => $why, 'tourist charged' => Money::format($booking->price_cents),
            'guide' => Money::format($guide), 'platform fee' => Money::format($fee),
        ]);
    }

    /** The tourist is not charged at all: the whole reservation is released. */
    public function refundTourist(Booking $booking, string $why, ?User $actor = null): void
    {
        $this->lifecycle->move($booking, BookingStatus::Refunded);
        $this->settle($booking, releaseCents: $booking->price_cents, guideCents: 0);
        $this->lifecycle->log($booking, BookingEvent::REFUNDED, $actor, ['why' => $why, 'tourist charged' => Money::format(0)]);
    }

    /** $refundPercent of the price is not charged; guide and platform share the rest in the usual proportion. */
    public function split(Booking $booking, int $refundPercent, string $why, ?User $actor = null): void
    {
        if ($refundPercent < 1 || $refundPercent > 99) {
            throw new BookingException('A split must be between 1% and 99%.');
        }

        $release = (int) round($booking->price_cents * $refundPercent / 100);
        $fee = (int) round($booking->attendedFeeCents() * (100 - $refundPercent) / 100);
        $guide = $booking->price_cents - $release - $fee;

        $this->lifecycle->move($booking, BookingStatus::Partial);
        $this->settle($booking, $release, $guide);
        $this->lifecycle->log($booking, BookingEvent::SPLIT, $actor, [
            'why' => $why, 'tourist charged' => Money::format($booking->price_cents - $release),
            'guide' => Money::format($guide), 'platform fee' => Money::format($fee),
        ]);
    }

    /**
     * Close the payment: charge what is not released, pay the guide's share, keep the rest as fee.
     * Also used directly for cancellations, where the booking is already "cancelled".
     */
    public function settle(Booking $booking, int $releaseCents, int $guideCents): void
    {
        $payment = $booking->payment()->lockForUpdate()->firstOrFail();

        if ($payment->isSettled()) {
            throw new BookingException('This payment has already been settled.');
        }

        $captureCents = $payment->amount_cents - $releaseCents;
        if ($releaseCents < 0 || $guideCents < 0 || $captureCents < 0 || $guideCents > $captureCents) {
            throw new BookingException('The amounts do not add up.');
        }

        if ($captureCents > 0) {
            $this->gateway->capture($payment, $captureCents);
        }
        if ($releaseCents > 0) {
            $this->gateway->release($payment, $releaseCents);
        }
        // Without payout details (tax number, bank account) the guide's share is kept until they exist.
        $held = $guideCents > 0 && ! $booking->tour->guide->canBePaid();
        if ($guideCents > 0 && ! $held) {
            $this->gateway->transfer($payment, $guideCents);
        }

        $payment->update([
            'captured_cents' => $captureCents,
            'released_cents' => $releaseCents,
            'transferred_cents' => $guideCents,
            'payout_held' => $held,
            'paid_out_at' => $guideCents > 0 && ! $held ? now() : null,
            'status' => 'settled',
            'settled_at' => now(),
        ]);

        // The fee the platform really earned on this booking.
        $booking->forceFill(['platform_fee_cents' => $captureCents - $guideCents])->save();
    }
}
