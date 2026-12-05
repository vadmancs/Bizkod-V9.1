<?php

namespace App\Enums;

/**
 * Every booking is in exactly one of these states.
 * (The team's process document uses the Hungarian names in brackets.)
 */
enum BookingStatus: string
{
    case Booked = 'booked';              // FOGLALVA – tourist paid, money is held
    case InProgress = 'in_progress';     // FOLYAMATBAN – checked in together
    case Finished = 'finished';          // BEFEJEZVE – tour closed, complaint window running
    case Dispute = 'dispute';            // VITA – payout locked, a person may have to decide
    case NotStarted = 'not_started';     // MEG_NEM_KEZDETT – no joint check-in in the time window
    case Cancelled = 'cancelled';        // LEMONDVA
    case PaidOut = 'paid_out';           // KIFIZETVE – the guide got the money
    case Refunded = 'refunded';          // VISSZATÉRÍTVE – the tourist got the money back
    case Partial = 'partial';            // RÉSZBEN – the money was split

    /** The only status changes the booking state machine allows. */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Booked => [self::InProgress, self::Cancelled, self::NotStarted],
            self::InProgress => [self::Finished, self::Dispute],
            self::Finished => [self::PaidOut, self::Dispute],
            self::Dispute => [self::PaidOut, self::Refunded, self::Partial],
            self::NotStarted => [self::PaidOut, self::Refunded, self::Dispute],
            default => [],
        }, true);
    }

    /** Nothing can happen to the booking any more. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Cancelled, self::PaidOut, self::Refunded, self::Partial], true);
    }

    /** Still blocks the guide's and the tourist's calendar. */
    public function isActive(): bool
    {
        return in_array($this, [self::Booked, self::InProgress], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Booked => 'Booked & paid',
            self::InProgress => 'Tour in progress',
            self::Finished => 'Finished',
            self::Dispute => 'In dispute',
            self::NotStarted => 'Did not start',
            self::Cancelled => 'Cancelled',
            self::PaidOut => 'Completed – guide paid',
            self::Refunded => 'Refunded',
            self::Partial => 'Money split',
        };
    }

    /** One sentence for "where is the money right now?". */
    public function moneyNote(): string
    {
        return match ($this) {
            self::Booked, self::InProgress, self::Finished, self::NotStarted => 'The payment is held safely by the payment provider.',
            self::Dispute => 'The payment is locked until the dispute is decided.',
            self::Cancelled => 'The payment was divided by the cancellation rule.',
            self::PaidOut => 'The guide has been paid.',
            self::Refunded => 'The tourist got the money back.',
            self::Partial => 'The payment was split between tourist and guide.',
        };
    }

    /** Colour of the status chip. */
    public function tone(): string
    {
        return match ($this) {
            self::Booked, self::InProgress, self::PaidOut => 'good',
            self::Finished => 'wait',
            self::Dispute, self::NotStarted => 'warn',
            default => 'plain',
        };
    }
}
