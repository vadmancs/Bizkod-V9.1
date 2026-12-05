<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\ComplaintReason;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    /** Bookings are only created and changed through the services in App\Services\Booking. */
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'booked'];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'problem_flag' => ComplaintReason::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'closed_at' => 'datetime',
            'complaint_deadline' => 'datetime',
            'objection_deadline' => 'datetime',
            'cancelled_at' => 'datetime',
            'meeting_lat' => 'float',
            'meeting_lng' => 'float',
        ];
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

    public function dispute(): HasOne
    {
        return $this->hasOne(Dispute::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(BookingEvent::class)->orderBy('id');
    }

    // ── Check-in window ───────────────────────────────────────────────

    public function checkinOpensAt(): CarbonInterface
    {
        return $this->starts_at->copy()->subSeconds(config('booking.checkin_opens_before'));
    }

    public function checkinClosesAt(): CarbonInterface
    {
        return $this->starts_at->copy()->addSeconds(config('booking.checkin_closes_after'));
    }

    public function isCheckinOpen(): bool
    {
        return $this->status === BookingStatus::Booked && now()->between($this->checkinOpensAt(), $this->checkinClosesAt());
    }

    /**
     * Did this person press "I've arrived" in time and close enough to the meeting point?
     * This is the proof of "was there" when the two did not check in together.
     */
    public function hasValidArrival(int $userId): bool
    {
        return $this->events()
            ->where('type', BookingEvent::ARRIVED)
            ->where('actor_id', $userId)
            ->whereNotNull('distance_m')
            ->where('distance_m', '<=', config('booking.arrival_radius_m'))
            ->whereBetween('created_at', [$this->checkinOpensAt(), $this->checkinClosesAt()])
            ->exists();
    }

    /** A version string that changes whenever something happens – used by the page to refresh itself. */
    public function version(): string
    {
        return $this->status->value.':'.$this->events()->count().':'.($this->dispute?->updated_at?->timestamp ?? 0);
    }
}
