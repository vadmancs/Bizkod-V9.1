<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Requests\DiscoverRequest;
use App\Models\City;
use App\Models\PointOfInterest;
use App\Models\Region;
use App\Models\Tag;
use App\Models\Tour;
use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DiscoverController extends Controller
{
    private const MAX_RESULTS = 500;

    private const PER_PAGE = 24;

    /** How many cities the big slider at the top shows. */
    private const HERO_SIZE = 8;

    public function __invoke(DiscoverRequest $request, RecommendationService $recommendations): View
    {
        $filters = $request->validated();
        $show = $filters['show'] ?? 'tours';
        $user = $request->user();

        // Rank everything that matches (hundreds of rows at most), then cut into pages.
        $tours = $recommendations->rank($user, Tour::published()->filter($filters)
            ->with(['tags', 'city.region', 'guide.guideProfile', 'guide.badges', 'stops'])
            ->withCount('reviews')->withAvg('reviews', 'rating')
            ->limit(self::MAX_RESULTS)->get());

        $places = $recommendations->rank($user, PointOfInterest::filter($filters)
            ->with(['tags', 'city.region'])
            ->limit(self::MAX_RESULTS)->get());

        $guides = $this->guides($filters);

        return view('discover', [
            'filters' => $filters,
            'show' => $show,
            'tours' => $this->paginate($tours, $request),
            'places' => $this->paginate($places, $request),
            'guides' => $this->paginate($guides, $request),
            'markers' => $this->markers($show, $tours, $places, $guides),
            'regions' => Region::with('cities')->orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
            'personalised' => (bool) $user?->personalization_consent,
            'hasTaste' => (bool) $user?->tagScores()->exists(),
            'destinations' => $this->destinations(),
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
            // Only verified guides are shown to tourists.
            ->whereHas('verification', fn (Builder $q) => $q->where('status', VerificationStatus::Verified))
            ->whereHas('guideProfile', fn (Builder $q) => $q
                ->when($filters['cities'] ?? null, fn (Builder $q, array $ids) => $q->whereIn('city_id', $ids))
                ->when($filters['regions'] ?? null, fn (Builder $q, array $ids) => $q->whereHas('city', fn (Builder $q) => $q->whereIn('region_id', $ids)))
                ->when($filters['language'] ?? null, fn (Builder $q, string $lang) => $q->whereJsonContains('languages', $lang))
            )
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhereHas('guideProfile', fn (Builder $q) => $q->where('headline', 'like', "%{$term}%"))
            ))
            ->when($filters['verified'] ?? false, fn (Builder $q) => $q->whereHas('badges'))
            ->with(['guideProfile.city.region', 'badges.agency'])
            ->withCount(['tours' => fn (Builder $q) => $q->published()])
            ->limit(self::MAX_RESULTS)
            ->get()
            ->sortByDesc(fn (User $guide) => $guide->guideProfile->rating_avg)
            ->values();
    }

    /**
     * The cities with the most published tours, for the slider at the top of the page.
     *
     * @return list<array{name: string, region: string, tours: int, photo: string, url: string}>
     */
    private function destinations(): array
    {
        return City::with('region')
            ->withCount(['tours' => fn (Builder $q) => $q->published()])
            ->orderByDesc('tours_count')
            ->orderBy('name')
            ->limit(self::HERO_SIZE)
            ->get()
            ->map(fn (City $city) => [
                'name' => $city->name,
                // Above the big town name: its region (for Belgrade, which is its own region, the country).
                'region' => $city->region->name === $city->name ? 'Serbia' : $city->region->name,
                'tours' => $city->tours_count,
                'photo' => $city->photoUrl(),
                'url' => route('discover', ['cities' => [$city->id]]).'#explore',
            ])
            ->all();
    }

    /** One page of an already sorted list, keeping the filters in the page links. */
    private function paginate(Collection $items, DiscoverRequest $request): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator($items->forPage($page, self::PER_PAGE)->values(), $items->count(), self::PER_PAGE, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
            'fragment' => 'explore',
        ]);
    }

    /**
     * Pins for the map (all matches, not only the current page). Only public data leaves the server.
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
