<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Message;
use App\Models\Review;
use App\Services\DocumentVault;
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
            'account' => $user->only(['name', 'username', 'email', 'phone', 'bio', 'personalization_consent', 'created_at']) + ['role' => $user->role->value],
            'consents' => $user->consents()->get(['type', 'version', 'accepted_at', 'ip']),
            'guide_profile' => $user->guideProfile?->only(['headline', 'languages', 'years_experience', 'terms_accepted_at']),
            'guide_verification' => $user->verification?->only(['status', 'licence_number', 'licence_expires_at', 'languages', 'ministry_consent', 'submitted_at', 'decided_at', 'rejection_reason']),
            'payout_details' => $user->payoutDetail?->only(['type', 'business_name', 'pib', 'registration_number', 'bank_account']),
            'reviews_written' => Review::where('tourist_id', $user->id)->get(['tour_id', 'rating', 'comment', 'created_at']),
            'notifications' => $user->messages()->get(['channel', 'subject', 'body', 'created_at']),
            'chat_messages_sent' => Message::where('sender_id', $user->id)->oldest('id')->get(['conversation_id', 'body', 'created_at']),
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

    /**
     * Delete the account. Related rows are removed by database cascades and the
     * uploaded files (ID photos, contract, profile photo) are removed from disk.
     */
    public function destroy(Request $request, DocumentVault $vault): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $user = $request->user();

        // Money that is reserved or disputed must be settled first – otherwise a
        // tourist's card would stay reserved, or a guide would lose a payout.
        $open = [BookingStatus::Booked, BookingStatus::InProgress, BookingStatus::Finished, BookingStatus::NotStarted, BookingStatus::Dispute];
        if ($user->bookings()->whereIn('status', $open)->exists() || $user->guideBookings()->whereIn('bookings.status', $open)->exists()) {
            return back()->withErrors(['password' => 'You still have open bookings. Cancel them or wait until they are closed, then delete your account.']);
        }

        $files = [...array_values($user->verification?->documents ?? []), $user->guideProfile?->photo, $user->payoutDetail?->contract];

        Auth::logout();
        $user->delete();
        foreach (array_filter($files) as $file) {
            $vault->delete($file);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('discover')->with('status', 'Your account and data were deleted.');
    }
}
