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
    public function authorize(Booking $booking, int $cents): string
    {
        return 'SIM-'.Str::upper((string) Str::ulid());
    }

    public function capture(Payment $payment, int $cents): void
    {
        // A real gateway would capture this part of the reserved amount here.
    }

    public function release(Payment $payment, int $cents): void
    {
        // A real gateway would cancel the rest of the reservation here.
    }

    public function transfer(Payment $payment, int $cents): void
    {
        // A real gateway would create a transfer to the guide's connected account here.
    }

    public function name(): string
    {
        return 'simulated';
    }
}
