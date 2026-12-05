<?php

namespace App\Http\Controllers\Guide;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\Country;
use App\Models\GuideProfile;
use App\Services\DocumentVault;
use App\Services\Verification\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The guide's public profile (photo, headline, city, languages, bio) and agency badges. */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('guide.profile', [
            'user' => $user,
            'profile' => $user->guideProfile ?? new GuideProfile([
                // Start from what was confirmed during verification.
                'languages' => $user->verification?->languages ?? ['English'],
                'city_id' => $user->verification?->city_id,
                'years_experience' => 0,
            ]),
            'countries' => Country::with('cities')->orderBy('name')->get(),
            'languages' => config('marketplace.languages'),
            'agencies' => Agency::with('city')->orderBy('name')->get(),
            'applications' => $user->badgeApplications()->get()->keyBy('agency_id'),
            'badges' => $user->badges()->pluck('agency_id')->flip(),
        ]);
    }

    public function update(Request $request, DocumentVault $vault, VerificationService $verification): RedirectResponse
    {
        $user = $request->user();
        $accepted = $user->guideProfile()->value('terms_accepted_at') !== null;

        $data = $request->validate([
            'headline' => ['required', 'string', 'max:120'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => [Rule::in(config('marketplace.languages'))],
            'years_experience' => ['required', 'integer', 'between:0,60'],
            'bio' => ['nullable', 'string', 'max:2000'],
            // Only real JPEG / PNG images, at most 4 MB and 4000 px wide.
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096', 'dimensions:max_width=4000,max_height=4000'],
            'guide_terms' => [$accepted ? 'nullable' : 'accepted'],
        ], ['guide_terms.accepted' => 'Please accept the commission and payout terms.']);

        $user->update(['bio' => $data['bio'] ?? null]);
        $profile = $user->guideProfile()->updateOrCreate([], collect($data)->only(['headline', 'city_id', 'languages', 'years_experience'])->all());

        if ($request->hasFile('photo')) {
            $vault->delete($profile->photo);
            $profile->photo = $vault->store($request->file('photo'), "profiles/{$user->id}");
        }
        if (! $accepted) {
            $verification->recordConsent($user, 'guide_terms', $request->ip());
            $profile->terms_accepted_at = now();
        }
        $profile->save();

        return redirect()->route('guide.profile.edit')->with('status', 'Profile saved.');
    }

    /** Ask an agency for its badge of approval. */
    public function applyForBadge(Request $request, Agency $agency): RedirectResponse
    {
        $data = $request->validate(['message' => ['nullable', 'string', 'max:500']]);
        $user = $request->user();

        abort_if($user->badges()->where('agency_id', $agency->id)->exists(), 422, 'You already hold this badge.');

        // One request per agency; after a "no" the guide may ask again.
        $user->badgeApplications()->updateOrCreate(
            ['agency_id' => $agency->id],
            ['status' => 'pending', 'message' => $data['message'] ?? null, 'decided_at' => null],
        );

        return back()->with('status', "Your request was sent to {$agency->name}.");
    }
}
