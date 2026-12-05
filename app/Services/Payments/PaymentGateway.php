<?php

namespace App\Services\Payments;

use App\Models\Booking;
use App\Models\Payment;

/**
 * The booking logic only talks to this interface. Today it is bound to the
 * simulated gateway; a real provider (e.g. Stripe Connect) can replace it
 * in AppServiceProvider without touching BookingService.
 */
interface PaymentGateway
{
    /** Take the money from the tourist and hold it. Returns the provider's reference. */
    public function charge(Booking $booking): string;

    /** Pay the guide (total minus platform fee) after the tour. */
    public function release(Payment $payment): void;

    public function name(): string;
}
