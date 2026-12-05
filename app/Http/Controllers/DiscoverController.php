<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\DiscoverRequest;
use App\Models\Country;
use App\Models\PointOfInterest;
use App\Models\Tag;
use App\Models\Tour;
use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DiscoverController extends Controller
{
    public function __invoke(DiscoverRequest $request, RecommendationService $recommendations): View
    {
        $filters = $request->validated();
        $show = $filters['show'] ?? 'tours';
        $user = $request->user();

        $tours = $recommendations->rank($user, Tour::published()->filter($filters)
            ->with(['tags', 'city.country', 'guide.guideProfile', 'guide.badges', 'stops'])
            ->limit(60)->get());

        $places = $recommendations->rank($user, PointOfInterest::filter($filters)
            ->with(['tags', 'city.country'])
            ->limit(60)->get());

        $guides = $this->guides($filters);

        return view('discover', [
            'filters' => $filters,
            'show' => $show,
            'tours' => $tours,
            'places' => $places,
            'guides' => $guides,
            'markers' => $this->markers($show, $tours, $places, $guides),
            'countries' => Country::with('cities')->orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
            'personalised' => (bool) $user?->personalization_consent,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, User>
     */
    private function guides(array $filters): Collection
    {
        return User::query()
            ->where('role', UserRole::Guide)
            ->whereHas('guideProfile', fn (Builder $q) => $q
                ->when($filters['cities'] ?? null, fn (Builder $q, array $ids) => $q->whereIn('city_id', $ids))
                ->when($filters['countries'] ?? null, fn (Builder $q, array $ids) => $q->whereHas('city', fn (Builder $q) => $q->whereIn('country_id', $ids)))
                ->when($filters['language'] ?? null, fn (Builder $q, string $lang) => $q->whereJsonContains('languages', $lang))
            )
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhereHas('guideProfile', fn (Builder $q) => $q->where('headline', 'like', "%{$term}%"))
            ))
            ->when($filters['verified'] ?? false, fn (Builder $q) => $q->whereHas('badges'))
            ->with(['guideProfile.city.country', 'badges.agency'])
            ->withCount(['tours' => fn (Builder $q) => $q->published()])
            ->limit(60)
            ->get()
            ->sortByDesc(fn (User $guide) => $guide->guideProfile->rating_avg)
            ->values();
    }

    /**
     * Pins for the map. Only public data leaves the server.
     *
     * @return list<array{lat: float, lng: float, title: string, subtitle: string, url: string}>
     */
    private function markers(string $show, Collection $tours, Collection $places, Collection $guides): array
    {
        return match ($show) {
            'places' => $places->map(fn (PointOfInterest $place) => [
                'lat' => $place->lat, 'lng' => $place->lng,
                'title' => $place->name, 'subtitle' => $place->city->name,
                'url' => route('places.show', $place),
            ])->all(),
            'guides' => $guides->map(fn (User $guide) => [
                // Guides are shown at their city, never at a home address.
                'lat' => $guide->guideProfile->city->lat + $this->jitter($guide->id),
                'lng' => $guide->guideProfile->city->lng + $this->jitter($guide->id + 7),
                'title' => $guide->name, 'subtitle' => $guide->guideProfile->headline,
                'url' => route('guides.show', $guide),
            ])->all(),
            default => $tours->map(fn (Tour $tour) => [
                'lat' => ($tour->stops->first()->lat ?? $tour->city->lat) + $this->jitter($tour->id),
                'lng' => ($tour->stops->first()->lng ?? $tour->city->lng) + $this->jitter($tour->id + 7),
                'title' => $tour->title, 'subtitle' => $tour->city->name.' · '.$tour->priceLabel(),
                'url' => route('tours.show', $tour),
            ])->all(),
        };
    }

    /** A tiny, stable offset so pins at the same spot do not hide each other. */
    private function jitter(int $seed): float
    {
        return (($seed * 37) % 11 - 5) * 0.0006;
    }
}
