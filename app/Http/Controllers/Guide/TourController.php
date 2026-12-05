<?php

namespace App\Http\Controllers\Guide;

use App\Http\Controllers\Controller;
use App\Http\Requests\TourRequest;
use App\Models\Country;
use App\Models\PointOfInterest;
use App\Models\Tag;
use App\Models\Tour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** A guide manages their own tours. */
class TourController extends Controller
{
    public function index(Request $request): View
    {
        return view('guide.tours.index', [
            'tours' => $request->user()->tours()->with('city')->withCount('bookings')->latest()->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Tour::class);

        return view('guide.tours.form', ['tour' => new Tour(['type' => 'private', 'status' => 'published', 'languages' => ['English']])] + $this->formOptions());
    }

    public function store(TourRequest $request): RedirectResponse
    {
        $tour = DB::transaction(function () use ($request) {
            // guide_id comes from the session, never from the form.
            $tour = $request->user()->tours()->create($request->tourAttributes());
            $this->syncRelations($tour, $request);

            return $tour;
        });

        return redirect()->route('guide.tours.edit', $tour)->with('status', 'Tour created.');
    }

    public function edit(Tour $tour): View
    {
        Gate::authorize('update', $tour);

        return view('guide.tours.form', ['tour' => $tour->load(['tags', 'stops', 'slots'])] + $this->formOptions());
    }

    /** TourRequest has already checked that this tour belongs to the signed-in guide. */
    public function update(TourRequest $request, Tour $tour): RedirectResponse
    {
        DB::transaction(function () use ($request, $tour) {
            $tour->update($request->tourAttributes());
            $this->syncRelations($tour, $request);
        });

        return back()->with('status', 'Tour saved.');
    }

    private function syncRelations(Tour $tour, TourRequest $request): void
    {
        $tour->tags()->sync($request->validated('tags'));

        $minutes = $request->validated('stop_minutes', []);
        $stops = collect($request->validated('stops', []))->values()
            ->mapWithKeys(fn ($poiId, int $position) => [$poiId => ['position' => $position, 'minutes' => $minutes[$poiId] ?? null]]);
        $tour->stops()->sync($stops);
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'countries' => Country::with('cities')->orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
            'places' => PointOfInterest::with('city')->orderBy('name')->get(),
            'languages' => config('marketplace.languages'),
        ];
    }
}
