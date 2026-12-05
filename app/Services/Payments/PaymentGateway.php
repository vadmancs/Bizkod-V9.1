<?php

namespace App\Services\Payments;

use App\Models\Booking;
use App\Models\Payment;

/**
 * The booking logic only talks to this interface. It follows the card
 * "authorize now, capture later" pattern (Stripe: PaymentIntent with manual
 * capture, plus Connect transfers):
 *
 *   authorize – at booking: reserve the amount on the tourist's card. Nothing is charged.
 *   capture   – when the tour is done: really charge (part of) the reserved amount.
 *   release   – give back the reservation that is not charged (cancelled, guide did not come…).
 *   transfer  – send the guide's share of the captured money to the guide.
 *
 * Note for a real provider: a card reservation only lives about 7 days. For a
 * tour booked earlier, the real gateway saves the card at booking and places
 * the reservation a few days before the start. The interface stays the same.
 *
 * Today it is bound to the simulated gateway; a Stripe gateway can replace it
 * in AppServiceProvider without touching the booking services.
 */
interface PaymentGateway
{
    /** Returns the provider's reference for the reservation. */
    public function authorize(Booking $booking, int $cents): string;

    public function capture(Payment $payment, int $cents): void;

    public function release(Payment $payment, int $cents): void;

    public function transfer(Payment $payment, int $cents): void;

    public function name(): string;
}
