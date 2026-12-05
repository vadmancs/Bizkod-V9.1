<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuideReport extends Model
{
    /** "safety" and "fake" block the guide at once, until a person has looked at it. */
    public const REASONS = [
        'safety' => 'I felt unsafe',
        'fake' => 'I think this is not a real licensed guide',
        'behaviour' => 'Rude or inappropriate behaviour',
        'other' => 'Something else',
    ];

    public const SUSPENDS = ['safety', 'fake'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guide_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
