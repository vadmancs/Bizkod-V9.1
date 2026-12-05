<?php

namespace App\Models;

use App\Enums\InteractionAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Interaction extends Model
{
    public const UPDATED_AT = null;

    /** Interactions are only written by RecommendationService. */
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['action' => InteractionAction::class, 'created_at' => 'datetime'];
    }

    public function item(): MorphTo
    {
        return $this->morphTo();
    }
}
