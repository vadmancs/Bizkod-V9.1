<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\ComplaintReason;
use App\Support\Party;
use App\Support\Pricing;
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

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function report(): HasOne
    {
        return $this->hasOne(GuideReport::class);
    }

    /** Only a tour that really started and was closed without a full refund can be reviewed – once. */
    public function canBeReviewed(): bool
    {
        return $this->hasAttendance()
            && in_array($this->status, [BookingStatus::PaidOut, BookingStatus::Partial], true)
            && ! $this->review()->exists();
    }

    /** The tourist was really there: the tour started for this booking, or they proved arriving at the meeting point. */
    public function canBeReported(): bool
    {
        return $this->status !== BookingStatus::Cancelled
            && $this->starts_at->isPast()
            && ($this->hasAttendance() || $this->hasValidArrival($this->tourist_id));
    }

    public function events(): HasMany
    {
        return $this->hasMany(BookingEvent::class)->orderBy('id');
    }

    // ── People and prices ─────────────────────────────────────────────

    public function party(): Party
    {
        return new Party($this->adults, $this->children, $this->babies);
    }

    /** Did the tour start for this booking (the guide counted who came)? */
    public function hasAttendance(): bool
    {
        return $this->attended_adults !== null;
    }

    /**
     * The platform's fee: 10% of the price of the people who really came.
     * Zero when the tour did not start for this booking.
     */
    public function attendedFeeCents(): int
    {
        return $this->hasAttendance()
            ? Pricing::fee($this->unit_price_cents, $this->attended_adults, (int) $this->attended_children)
            : 0;
    }

    /** What the guide gets if the tour is paid out normally, as far as it is known now. */
    public function expectedPayoutCents(): int
    {
        $fee = $this->hasAttendance() || $this->status !== BookingStatus::Booked
            ? $this->attendedFeeCents()
            : Pricing::fee($this->unit_price_cents, $this->adults, $this->children); // before the tour: if everybody comes

        return $this->price_cents - $fee;
    }

    // ── Meeting window (name kept from the first version: "check-in") ───────────────────────────────────────────────

    public function checkinOpensAt(): CarbonInterface
    {
        return $this->starts_at->copy()->subSeconds(config('booking.checkin_opens_before'));
    }

    public function checkinClosesAt(): CarbonInterface
    {
        return $this->starts_at->copy()->addSeconds(config('booking.checkin_closes_after'));
    }

    /** From this moment the guide may start the tour without guests who have not arrived. */
    public function forceStartAt(): CarbonInterface
    {
        return $this->starts_at->copy()->addSeconds(config('booking.force_start_after'));
    }

    public function isCheckinOpen(): bool
    {
        return $this->status === BookingStatus::Booked && now()->between($this->checkinOpensAt(), $this->checkinClosesAt());
    }

    /**
     * Did this person press "I've arrived" in time and close enough to the meeting point?
     * This is the proof of "was there", and what the guide needs to start the tour.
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
        // On a group date the guide's page also shows the other guests, so their events count too.
        $events = $this->tour_slot_id === null
            ? $this->events()->count()
            : BookingEvent::whereIn('booking_id', self::where('tour_slot_id', $this->tour_slot_id)->select('id'))->count();

        return $this->status->value.':'.$events.':'.($this->dispute?->updated_at?->timestamp ?? 0);
    }
}
