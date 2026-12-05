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
    case NotStarted = 'not_started';     // MEG_NEM_KEZDETT – the tour was not started in the time window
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
            self::Booked => 'Booked',
            self::InProgress => 'Tour in progress',
            self::Finished => 'Finished',
            self::Dispute => 'In dispute',
            self::NotStarted => 'Did not start',
            self::Cancelled => 'Cancelled',
            self::PaidOut => 'Completed – guide paid',
            self::Refunded => 'Not charged',
            self::Partial => 'Partly charged',
        };
    }

    /** One sentence for "where is the money right now?". */
    public function moneyNote(): string
    {
        return match ($this) {
            self::Booked, self::InProgress, self::Finished, self::NotStarted => 'The price is reserved on the tourist\'s card. It is charged only when the tour is done.',
            self::Dispute => 'Nothing is charged or paid until the dispute is decided.',
            self::Cancelled => 'The cancellation rule decided what was charged.',
            self::PaidOut => 'The tourist was charged and the guide has been paid.',
            self::Refunded => 'The tourist was not charged; the reservation on the card was released.',
            self::Partial => 'The tourist was charged only a part of the price.',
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
