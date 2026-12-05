<?php

namespace App\Http\Controllers;

use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "My data": the user can see what the recommender learned, switch tracking
 * off, download everything we hold about them, or delete the account (GDPR).
 */
class PrivacyController extends Controller
{
    public function __construct(private readonly RecommendationService $recommendations) {}

    public function show(Request $request): View
    {
        $user = $request->user();

        return view('privacy', [
            'user' => $user,
            'taste' => $this->recommendations->tasteProfile($user),
            'interactionCount' => $user->interactions()->count(),
        ]);
    }

    public function consent(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'personalization_consent' => ['required', 'boolean'],
            'then' => ['nullable', Rule::in(['swipe'])],   // where to go after switching on
        ]);

        $user = $request->user();
        $user->personalization_consent = (bool) $data['personalization_consent'];
        $user->save();

        // Withdrawing consent also erases what was collected so far.
        if (! $user->personalization_consent) {
            $this->recommendations->forget($user);
        }

        if (! $user->personalization_consent) {
            return back()->with('status', 'Personalisation is off and your activity history was erased.');
        }

        return ($data['then'] ?? null) === 'swipe'
            ? redirect()->route('swipe.index')->with('status', 'Personal recommendations are on. Swipe a few cards so we can learn your taste.')
            : back()->with('status', 'Personalisation is on. Swipe a few cards so we can learn your taste.');
    }

    /** Download everything stored about the signed-in user as a JSON file. */
    public function export(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = [
            'exported_at' => now()->toIso8601String(),
            'account' => $user->only(['name', 'email', 'bio', 'personalization_consent', 'created_at']) + ['role' => $user->role->value],
            'guide_profile' => $user->guideProfile?->only(['headline', 'languages', 'years_experience']),
            'bookings' => $user->bookings()->with('tour:id,title')->get()->map(fn ($b) => [
                'tour' => $b->tour->title, 'starts_at' => $b->starts_at->toIso8601String(),
                'adults' => $b->adults, 'children' => $b->children, 'babies' => $b->babies, 'price_cents' => $b->price_cents, 'status' => $b->status->value,
            ]),
            'taste_profile' => $this->recommendations->tasteProfile($user)->map(fn ($row) => ['tag' => $row->tag->name, 'score' => $row->score]),
            'activity' => $user->interactions()->oldest()->get()->map(fn ($i) => [
                'action' => $i->action->value, 'item' => $i->item_type.'#'.$i->item_id, 'at' => $i->created_at->toIso8601String(),
            ]),
        ];

        return response()->json($data, 200, ['Content-Disposition' => 'attachment; filename="my-data.json"'], JSON_PRETTY_PRINT);
    }

    /** Delete the account. Related rows are removed by database cascades. */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $user = $request->user();
        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('discover')->with('status', 'Your account and data were deleted.');
    }
}
