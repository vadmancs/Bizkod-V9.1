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
            $user->isGuide() && ! $user->guideProfile()->exists() => redirect()->route('guide.profile.edit'),
            $user->isGuide() => redirect()->route('guide.bookings.index'),
            $user->isAdmin() => redirect()->route('admin.disputes.index'),
            $user->isTourist() && $user->onboarded_at === null => redirect()->route('onboarding.show'),
            default => redirect()->route('discover'),
        };
    }
}
