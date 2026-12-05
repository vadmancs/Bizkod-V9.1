<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\GuideReport;
use App\Services\Verification\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** What a tourist can say about a guide after a booking: a review, or a report. */
class FeedbackController extends Controller
{
    /**
     * A review is only possible for the tourist's own booking, after a tour
     * that really started and was closed – so every review is a verified one.
     */
    public function review(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);
        abort_unless($booking->canBeReviewed(), 422, 'This booking cannot be reviewed.');

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($booking, $data) {
            $booking->review()->create($data + [
                'tour_id' => $booking->tour_id, 'guide_id' => $booking->tour->guide_id, 'tourist_id' => $booking->tourist_id,
            ]);

            // Keep the guide's average up to date (row locked so two reviews cannot overwrite each other).
            $profile = $booking->tour->guide->guideProfile()->lockForUpdate()->first();
            if ($profile !== null) {
                $count = $profile->rating_count + 1;
                $profile->forceFill([
                    'rating_avg' => round(($profile->rating_avg * $profile->rating_count + $data['rating']) / $count, 2),
                    'rating_count' => $count,
                ])->save();
            }
        });

        return back()->with('status', 'Thank you for your review!');
    }

    /**
     * Report a guide. A safety report, or "this is not a real guide", hides the
     * guide's tours at once until a person has looked at it.
     */
    public function report(Request $request, Booking $booking, VerificationService $verification): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);
        // Only somebody who was really there can report: the tour started for this booking,
        // or the tourist proved being at the meeting point. Otherwise a stranger could book,
        // stay at home and get a guide suspended.
        abort_unless($booking->canBeReported(), 422, 'You can report a guide after you were at the meeting point of your tour.');
        abort_if($booking->report()->exists(), 422, 'You already reported this booking.');

        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(GuideReport::REASONS))],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $guide = $booking->tour->guide;
        $booking->report()->create($data + ['guide_id' => $guide->id, 'reporter_id' => $request->user()->id]);

        if (in_array($data['reason'], GuideReport::SUSPENDS, true) && $guide->verification !== null) {
            $verification->suspend($guide->verification, null, 'Report by a tourist: '.GuideReport::REASONS[$data['reason']]);
        }

        return back()->with('status', 'Thank you. Our team will look at your report.');
    }
}
