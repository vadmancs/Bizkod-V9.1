<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the evidence log of a booking: who pressed what, when and
 * (only if they shared it at that moment) how far from the meeting point.
 */
class BookingEvent extends Model
{
    public const UPDATED_AT = null;

    public const BOOKED = 'booked';

    public const CANCELLED = 'cancelled';

    public const DEMO_START = 'demo_start';

    public const ARRIVED = 'arrived';

    public const TOUR_STARTED = 'tour_started';

    public const NO_SHOW = 'no_show';

    public const PROBLEM_FLAGGED = 'problem_flagged';

    public const PROBLEM_WITHDRAWN = 'problem_withdrawn';

    public const TOUR_ENDED = 'tour_ended';

    public const CHECKED_OUT = 'checked_out';

    public const AUTO_CLOSED = 'auto_closed';

    public const CONFIRMED_OK = 'confirmed_ok';

    public const COMPLAINT_REJECTED = 'complaint_rejected';

    public const DISPUTE_OPENED = 'dispute_opened';

    public const OFFER_MADE = 'offer_made';

    public const OFFER_ACCEPTED = 'offer_accepted';

    public const ADMIN_DECISION = 'admin_decision';

    public const PAID_OUT = 'paid_out';

    public const REFUNDED = 'refunded';

    public const SPLIT = 'split';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime', 'lat' => 'float', 'lng' => 'float'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function label(): string
    {
        return match ($this->type) {
            self::BOOKED => 'Booked – price reserved on the card',
            self::CANCELLED => 'Cancelled',
            self::DEMO_START => 'Demo: start time moved to now',
            self::ARRIVED => 'Pressed "I\'ve arrived"',
            self::TOUR_STARTED => 'Guide started the tour',
            self::NO_SHOW => 'The tour did not start for this booking',
            self::PROBLEM_FLAGGED => 'Reported a problem during the tour',
            self::PROBLEM_WITHDRAWN => 'Withdrew the problem report',
            self::TOUR_ENDED => 'Guide pressed "End tour"',
            self::CHECKED_OUT => 'Checked out together – tour finished',
            self::AUTO_CLOSED => 'Closed automatically at the planned end',
            self::CONFIRMED_OK => 'Tourist confirmed everything was fine',
            self::COMPLAINT_REJECTED => 'Complaint rejected automatically',
            self::DISPUTE_OPENED => 'Dispute opened – payout locked',
            self::OFFER_MADE => 'Guide offered a partial refund',
            self::OFFER_ACCEPTED => 'Tourist accepted the offer',
            self::ADMIN_DECISION => 'Admin decision',
            self::PAID_OUT => 'Tourist charged, guide paid',
            self::REFUNDED => 'Tourist not charged – reservation released',
            self::SPLIT => 'Tourist charged a part of the price',
            default => $this->type,
        };
    }
}
