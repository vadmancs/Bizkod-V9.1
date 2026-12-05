<?php

namespace App\Models;

use App\Models\Concerns\HasTags;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PointOfInterest extends Model
{
    use HasTags;

    protected $table = 'points_of_interest';

    protected $fillable = ['city_id', 'name', 'description', 'lat', 'lng'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float'];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function tours(): BelongsToMany
    {
        return $this->belongsToMany(Tour::class, 'tour_stops');
    }

    /**
     * @param  array<string, mixed>  $filters  validated values from DiscoverRequest
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(
                fn (Builder $q) => $q->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%")
            ))
            ->when($filters['cities'] ?? null, fn (Builder $q, array $ids) => $q->whereIn('city_id', $ids))
            ->when($filters['countries'] ?? null, fn (Builder $q, array $ids) => $q->whereHas(
                'city', fn (Builder $q) => $q->whereIn('country_id', $ids)
            ))
            ->when($filters['tags'] ?? null, fn (Builder $q, array $ids) => $q->whereHas(
                'tags', fn (Builder $q) => $q->whereIn('tags.id', $ids)
            ));
    }
}
