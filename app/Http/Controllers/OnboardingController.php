<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use App\Services\RecommendationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** First screen for a new tourist: consent + a few interests (solves the "cold start"). */
class OnboardingController extends Controller
{
    public function show(Request $request): View
    {
        return view('onboarding', ['tags' => Tag::orderBy('name')->get(), 'user' => $request->user()]);
    }

    public function store(Request $request, RecommendationService $recommendations): RedirectResponse
    {
        $data = $request->validate([
            'personalization_consent' => ['sometimes', 'boolean'],
            'interests' => ['nullable', 'array', 'max:8'],
            'interests.*' => ['integer', 'exists:tags,id'],
        ]);

        $user = $request->user();
        $user->personalization_consent = (bool) ($data['personalization_consent'] ?? false);
        $user->onboarded_at = now();
        $user->save();

        // Without consent the interests are not stored at all.
        $recommendations->setInterests($user, array_map('intval', $data['interests'] ?? []));

        return $user->personalization_consent
            ? redirect()->route('swipe.index')->with('status', 'All set! Swipe a few cards so we can learn your taste.')
            : redirect()->route('discover');
    }
}
