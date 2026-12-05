<?php

namespace App\Models;

use App\Models\Concerns\HasTags;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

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

    /**
     * The photo of the place: public/images/places/<slug>.jpg (fetched by
     * tools/fetch-photos.php). Without one, the photo of its town is used.
     */
    public function photoUrl(): string
    {
        return ($file = $this->photoFile()) ? asset($file) : $this->city->photoUrl();
    }

    /** The picture file of this place inside /public, or null when there is none. */
    public function photoFile(): ?string
    {
        $file = 'images/places/'.Str::slug($this->name).'.jpg';

        return is_file(public_path($file)) ? $file : null;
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
            ->when($filters['regions'] ?? null, fn (Builder $q, array $ids) => $q->whereHas(
                'city', fn (Builder $q) => $q->whereIn('region_id', $ids)
            ))
            ->when($filters['tags'] ?? null, fn (Builder $q, array $ids) => $q->whereHas(
                'tags', fn (Builder $q) => $q->whereIn('tags.id', $ids)
            ));
    }
}
