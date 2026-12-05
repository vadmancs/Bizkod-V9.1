<?php

namespace App\Http\Controllers;

use App\Enums\InteractionAction;
use App\Models\PointOfInterest;
use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlaceController extends Controller
{
    public function show(Request $request, PointOfInterest $place, RecommendationService $recommendations): View
    {
        $place->load(['tags', 'city.country']);

        if ($request->user()?->isTourist()) {
            $recommendations->record($request->user(), $place, InteractionAction::View);
        }

        return view('places.show', [
            'place' => $place,
            'tours' => $place->tours()->published()->with(['tags', 'city.country', 'guide.badges'])->get(),
        ]);
    }
}
