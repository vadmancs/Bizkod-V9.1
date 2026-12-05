<?php

namespace App\Services\Payments;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Str;

/**
 * Demo gateway: always succeeds, moves no real money and never sees card data.
 * The amounts are still recorded on the payment row by Settlement.
 */
class SimulatedPaymentGateway implements PaymentGateway
{
    public function charge(Booking $booking): string
    {
        return 'SIM-'.Str::upper((string) Str::ulid());
    }

    public function transfer(Payment $payment, int $cents): void
    {
        // A real gateway would create a transfer to the guide's connected account here.
    }

    public function refund(Payment $payment, int $cents): void
    {
        // A real gateway would create a (partial) refund of the charge here.
    }

    public function name(): string
    {
        return 'simulated';
    }
}
