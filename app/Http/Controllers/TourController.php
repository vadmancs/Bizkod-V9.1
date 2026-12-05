<?php

namespace App\Http\Controllers;

use App\Enums\InteractionAction;
use App\Models\Tour;
use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TourController extends Controller
{
    public function show(Request $request, Tour $tour, RecommendationService $recommendations): View
    {
        Gate::authorize('view', $tour);

        $tour->load(['tags', 'city.region', 'stops.city', 'guide.guideProfile', 'guide.badges.agency', 'guide.verification', 'agency']);

        // Any signed-in user can get recommendations; looking at your own tour teaches nothing.
        if ($request->user() && $request->user()->id !== $tour->guide_id) {
            $recommendations->record($request->user(), $tour, InteractionAction::View);
        }

        return view('tours.show', [
            'tour' => $tour,
            'slots' => $tour->slots()->where('starts_at', '>', now())->whereColumn('booked', '<', 'capacity')->get(),
            'similar' => $recommendations->similarTours($tour, 4),
            'reviews' => $tour->reviews()->with('tourist')->latest()->limit(6)->get(),
            'reviewStats' => $tour->reviews()->selectRaw('COUNT(*) AS n, COALESCE(AVG(rating), 0) AS average')->toBase()->first(),
            'hours' => $tour->guide->availabilities()->orderBy('weekday')->get(),
        ]);
    }
}
