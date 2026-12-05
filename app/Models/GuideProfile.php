<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuideProfile extends Model
{
    protected $fillable = ['city_id', 'headline', 'languages', 'years_experience'];

    protected function casts(): array
    {
        return ['languages' => 'array', 'rating_avg' => 'float', 'photo' => 'array', 'terms_accepted_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
