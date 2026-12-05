<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** Where to send someone right after login or registration. */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        return match (true) {
            // A guide first goes through verification, then sets up a profile, then works from the calendar.
            $user->isGuide() && ! $user->verification?->status->canPrepare() => redirect()->route('guide.verification.show'),
            $user->isGuide() && ! $user->guideProfile()->exists() => redirect()->route('guide.profile.edit'),
            $user->isGuide() => redirect()->route('guide.calendar'),
            $user->isAdmin() => redirect()->route('review.applications.index'),
            $user->isAgency() => redirect()->route('agency.dashboard'),
            $user->isTourist() && $user->onboarded_at === null => redirect()->route('onboarding.show'),
            default => redirect()->route('discover'),
        };
    }
}
