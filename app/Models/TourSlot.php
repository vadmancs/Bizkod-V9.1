<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourSlot extends Model
{
    public $timestamps = false;

    protected $fillable = ['starts_at', 'capacity'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function remaining(): int
    {
        return max(0, $this->capacity - $this->booked);
    }
}
