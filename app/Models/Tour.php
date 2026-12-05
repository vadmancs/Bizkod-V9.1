<?php

namespace App\Models;

use App\Enums\TourType;
use App\Models\Concerns\HasTags;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tour extends Model
{
    use HasTags;

    protected $fillable = [
        'city_id', 'title', 'description', 'type', 'duration_minutes',
        'price_cents', 'max_group_size', 'languages', 'status',
    ];

    protected function casts(): array
    {
        return ['type' => TourType::class, 'languages' => 'array'];
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guide_id');
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function stops(): BelongsToMany
    {
        return $this->belongsToMany(PointOfInterest::class, 'tour_stops')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(TourSlot::class)->orderBy('starts_at');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Where guide and tourist meet: the first stop, or the city centre if the tour has no stops.
     *
     * @return array{name: string, lat: float, lng: float}
     */
    public function meetingPoint(): array
    {
        $first = $this->stops()->first();

        return $first
            ? ['name' => $first->name, 'lat' => $first->lat, 'lng' => $first->lng]
            : ['name' => $this->city->name.' city centre', 'lat' => $this->city->lat, 'lng' => $this->city->lng];
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isGroup(): bool
    {
        return $this->type === TourType::Group;
    }

    public function priceLabel(): string
    {
        return Money::format($this->price_cents).($this->isGroup() ? ' / person' : ' / group');
    }

    public function durationLabel(): string
    {
        $hours = intdiv($this->duration_minutes, 60);
        $minutes = $this->duration_minutes % 60;

        return trim(($hours ? "{$hours} h " : '').($minutes ? "{$minutes} min" : ''));
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published');
    }

    /**
     * Apply the Discover page filters.
     *
     * @param  array<string, mixed>  $filters  validated values from DiscoverRequest
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(
                fn (Builder $q) => $q
                    ->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('guide', fn (Builder $q) => $q->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('city', fn (Builder $q) => $q->where('name', 'like', "%{$term}%"))
            ))
            ->when($filters['cities'] ?? null, fn (Builder $q, array $ids) => $q->whereIn('city_id', $ids))
            ->when($filters['countries'] ?? null, fn (Builder $q, array $ids) => $q->whereHas(
                'city', fn (Builder $q) => $q->whereIn('country_id', $ids)
            ))
            ->when($filters['tags'] ?? null, fn (Builder $q, array $ids) => $q->whereHas(
                'tags', fn (Builder $q) => $q->whereIn('tags.id', $ids)
            ))
            ->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters['max_price'] ?? null, fn (Builder $q, $max) => $q->where('price_cents', '<=', (int) $max * 100))
            ->when($filters['max_hours'] ?? null, fn (Builder $q, $max) => $q->where('duration_minutes', '<=', (int) $max * 60))
            ->when($filters['language'] ?? null, fn (Builder $q, string $lang) => $q->whereJsonContains('languages', $lang))
            ->when($filters['verified'] ?? false, fn (Builder $q) => $q->whereHas('guide.badges'))
            // Private tours can be arranged for any day; group tours need a slot on that day.
            ->when($filters['date'] ?? null, fn (Builder $q, string $date) => $q->where(
                fn (Builder $q) => $q
                    ->where('type', TourType::Private->value)
                    ->orWhereHas('slots', fn (Builder $q) => $q->whereDate('starts_at', $date)->whereColumn('booked', '<', 'capacity'))
            ));
    }
}
