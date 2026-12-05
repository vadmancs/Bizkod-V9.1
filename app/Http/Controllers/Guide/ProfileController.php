<?php

namespace App\Http\Controllers\Guide;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\GuideProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The guide's public profile (headline, city, languages, bio). */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('guide.profile', [
            'user' => $request->user(),
            'profile' => $request->user()->guideProfile ?? new GuideProfile(['languages' => ['English'], 'years_experience' => 0]),
            'countries' => Country::with('cities')->orderBy('name')->get(),
            'languages' => config('marketplace.languages'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'headline' => ['required', 'string', 'max:120'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => [Rule::in(config('marketplace.languages'))],
            'years_experience' => ['required', 'integer', 'between:0,60'],
            'bio' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $user->update(['bio' => $data['bio'] ?? null]);
        $user->guideProfile()->updateOrCreate([], collect($data)->except('bio')->all());

        return redirect()->route('guide.tours.index')->with('status', 'Profile saved.');
    }
}
