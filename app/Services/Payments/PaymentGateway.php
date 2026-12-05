<?php

namespace App\Services\Payments;

use App\Models\Booking;
use App\Models\Payment;

/**
 * The booking logic only talks to this interface. It has the same three steps
 * as Stripe Connect's "separate charges and transfers":
 *
 *   charge   – take the money from the tourist; it waits at the provider
 *   transfer – later, send (part of) it on to the guide
 *   refund   – or send (part of) it back to the tourist
 *
 * Today it is bound to the simulated gateway; a Stripe gateway can replace it
 * in AppServiceProvider without touching the booking services.
 */
interface PaymentGateway
{
    /** Returns the provider's reference for the charge. */
    public function charge(Booking $booking): string;

    public function transfer(Payment $payment, int $cents): void;

    public function refund(Payment $payment, int $cents): void;

    public function name(): string;
}
