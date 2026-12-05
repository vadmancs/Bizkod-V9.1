<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    /** Bookings are only created and changed through BookingService. */
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['status' => BookingStatus::class, 'starts_at' => 'datetime'];
    }

    public function tourist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tourist_id');
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(TourSlot::class, 'tour_slot_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function totalLabel(): string
    {
        return Money::format($this->total_cents);
    }

    /** What the guide receives after the platform commission. */
    public function payoutLabel(): string
    {
        return Money::format($this->total_cents - $this->platform_fee_cents);
    }
}
