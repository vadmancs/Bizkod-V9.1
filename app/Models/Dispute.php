<?php

namespace App\Models;

use App\Enums\ComplaintReason;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dispute extends Model
{
    /** Disputes are only created and changed through App\Services\Booking\DisputeService. */
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reason' => ComplaintReason::class, 'needs_admin' => 'boolean', 'resolved_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isOpen(): bool
    {
        return $this->resolved_at === null;
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    /** Until when guide and tourist may settle between themselves. */
    public function agreementDeadline(): CarbonInterface
    {
        return $this->created_at->copy()->addHours(config('booking.agreement_hours'));
    }

    public function adminDeadline(): CarbonInterface
    {
        return $this->created_at->copy()->addHours(config('booking.admin_decision_hours'));
    }
}
