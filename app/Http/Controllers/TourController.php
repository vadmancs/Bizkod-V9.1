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

        $tour->load(['tags', 'city.country', 'stops.city', 'guide.guideProfile', 'guide.badges.agency', 'agency']);

        if ($request->user()?->isTourist()) {
            $recommendations->record($request->user(), $tour, InteractionAction::View);
        }

        return view('tours.show', [
            'tour' => $tour,
            'slots' => $tour->slots()->where('starts_at', '>', now())->whereColumn('booked', '<', 'capacity')->get(),
            'similar' => $recommendations->similarTours($tour, 4),
        ]);
    }
}
