<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DocumentVault;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function show(Request $request, User $guide): View
    {
        abort_unless($this->visible($request, $guide), 404);

        $guide->load(['guideProfile.city.region', 'badges.agency', 'verification']);

        return view('guides.show', [
            'guide' => $guide,
            'tours' => $guide->tours()->published()->with(['tags', 'city.region', 'guide.badges', 'stops'])->withCount('reviews')->withAvg('reviews', 'rating')->get(),
            'cancellations' => $guide->recentGuideCancellations(),
            'reviews' => $guide->reviewsReceived()->with(['tourist', 'tour'])->limit(8)->get(),
        ]);
    }

    /** The public profile photo. Stored privately and encrypted like every upload; sent only for visible guides. */
    public function photo(Request $request, User $guide, DocumentVault $vault): Response
    {
        $photo = $guide->guideProfile?->photo;
        abort_unless($photo !== null && $this->visible($request, $guide), 404);

        return response($vault->read($photo) ?? abort(404), 200, [
            'Content-Type' => in_array($photo['mime'], ['image/jpeg', 'image/png'], true) ? $photo['mime'] : 'application/octet-stream',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /** A guide page exists for verified guides. The guide and reviewers can also see it before that. */
    private function visible(Request $request, User $guide): bool
    {
        return $guide->isGuide() && $guide->guideProfile()->exists()
            && ($guide->isVerifiedGuide() || $request->user()?->is($guide) || $request->user()?->isReviewer());
    }
}
