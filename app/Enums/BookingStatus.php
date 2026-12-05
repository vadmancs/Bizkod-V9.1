<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';       // tourist asked, guide has not answered
    case Accepted = 'accepted';     // guide said yes, waiting for payment
    case Paid = 'paid';             // money is held by the platform
    case Completed = 'completed';   // tour happened, money released to the guide
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    /**
     * The only status changes the booking state machine allows.
     */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Pending => [self::Accepted, self::Declined, self::Cancelled],
            self::Accepted => [self::Paid, self::Cancelled],
            self::Paid => [self::Completed],
            default => [],
        }, true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for guide',
            self::Accepted => 'Accepted – awaiting payment',
            self::Paid => 'Confirmed & paid',
            self::Completed => 'Completed',
            self::Declined => 'Declined',
            self::Cancelled => 'Cancelled',
        };
    }
}
