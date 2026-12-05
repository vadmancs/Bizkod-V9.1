<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A booked 5-minute verification video call between a guide and a reviewer. */
class VerificationCall extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'reminded_at' => 'datetime'];
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guide_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    /** Demo: a Jitsi Meet room instead of our own video. */
    public function link(): string
    {
        return 'https://meet.jit.si/'.$this->room;
    }

    public function canReschedule(): bool
    {
        return now()->lessThan($this->starts_at->copy()->subHours(config('verification.reschedule_hours')));
    }
}
