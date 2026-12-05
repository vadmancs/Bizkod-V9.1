<?php

namespace App\Http\Controllers\Guide;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The guide reads the reviews of their tours and can answer each one in public. */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $guide = $request->user();
        $counts = Review::where('guide_id', $guide->id)->selectRaw('rating, COUNT(*) AS n')->groupBy('rating')->pluck('n', 'rating');

        return view('guide.reviews', [
            'profile' => $guide->guideProfile,
            'counts' => $counts,
            'total' => $counts->sum(),
            'reviews' => $guide->reviewsReceived()->with(['tourist', 'tour'])->paginate(20),
        ]);
    }

    public function reply(Request $request, Review $review, ReviewService $reviews): RedirectResponse
    {
        abort_unless($review->guide_id === $request->user()->id, 403);
        $data = $request->validate(['reply' => ['required', 'string', 'min:2', 'max:1000']]);

        $reviews->reply($review, $request->user(), $data['reply']);

        return back()->with('status', 'Your answer is now shown under the review.');
    }
}
