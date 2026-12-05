<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One payment per booking.
 *
 *   status "authorized": amount_cents is reserved on the tourist's card, nothing is charged yet.
 *   status "settled":    captured_cents was charged, released_cents was never charged,
 *                        transferred_cents of the charged money went to the guide.
 */
class Payment extends Model
{
    /** Payments are only created and changed through App\Services\Booking\Settlement. */
    protected $guarded = ['id'];

    protected $attributes = ['captured_cents' => 0, 'released_cents' => 0, 'transferred_cents' => 0];

    protected function casts(): array
    {
        return ['settled_at' => 'datetime', 'paid_out_at' => 'datetime', 'payout_held' => 'boolean'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function isSettled(): bool
    {
        return $this->status === 'settled';
    }

    /** What stays with the platform: the charged amount minus the guide's payout. */
    public function platformCents(): int
    {
        return $this->captured_cents - $this->transferred_cents;
    }
}
