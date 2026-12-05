<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** Payments are only created and changed through App\Services\Booking\Settlement. */
    protected $guarded = ['id'];

    protected $attributes = ['refunded_cents' => 0, 'transferred_cents' => 0];

    protected function casts(): array
    {
        return ['settled_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function isSettled(): bool
    {
        return $this->status === 'settled';
    }

    /** What stays with the platform after refund and payout. */
    public function platformCents(): int
    {
        return $this->amount_cents - $this->refunded_cents - $this->transferred_cents;
    }
}
