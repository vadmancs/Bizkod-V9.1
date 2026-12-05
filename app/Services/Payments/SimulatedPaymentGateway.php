<?php

namespace App\Services\Payments;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Str;

/**
 * Demo gateway: always succeeds, moves no real money and never sees card data.
 */
class SimulatedPaymentGateway implements PaymentGateway
{
    public function charge(Booking $booking): string
    {
        return 'SIM-'.Str::upper((string) Str::ulid());
    }

    public function release(Payment $payment): void
    {
        // Nothing to do – a real gateway would trigger the payout here.
    }

    public function name(): string
    {
        return 'simulated';
    }
}
