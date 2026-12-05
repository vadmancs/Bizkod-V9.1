<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class GuideController extends Controller
{
    /** Public profile page of a guide. */
    public function show(User $guide): View
    {
        abort_unless($guide->isGuide() && $guide->guideProfile()->exists(), 404);

        $guide->load(['guideProfile.city.country', 'badges.agency']);

        return view('guides.show', [
            'guide' => $guide,
            'cancellations' => $guide->recentGuideCancellations(),
            'tours' => $guide->tours()->published()->with(['tags', 'city.country', 'guide.badges'])->get(),
        ]);
    }
}
