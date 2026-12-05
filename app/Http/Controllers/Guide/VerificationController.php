<?php

namespace App\Http\Controllers\Guide;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\GuideVerification;
use App\Models\Region;
use App\Models\User;
use App\Services\Verification\CallSlots;
use App\Services\Verification\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The guide's side of verification: contact check, documents, video call, waiting. */
class VerificationController extends Controller
{
    public function __construct(private readonly VerificationService $verification) {}

    public function show(Request $request, CallSlots $slots): View
    {
        $user = $request->user();
        $verification = $user->verification()->with(['call.host', 'city'])->firstOrFail();
        $picksCall = in_array($verification->status, [VerificationStatus::DocumentsUploaded, VerificationStatus::CallBooked], true);

        return view('guide.verification', [
            'user' => $user,
            'verification' => $verification,
            'status' => $verification->status,
            'regions' => Region::with('cities')->orderBy('name')->get(),
            'languages' => config('marketplace.languages'),
            'slots' => $picksCall ? $slots->free($verification->city) : collect(),
            'day' => $request->query('day'),
        ]);
    }

    public function resendEmail(Request $request): RedirectResponse
    {
        abort_if($request->user()->email_verified_at !== null, 403);
        $this->verification->sendEmailLink($request->user());

        return back()->with('status', 'We sent the link again. In this demo you find it under "Notifications".');
    }

    /** Target of the signed link in the e-mail. The link only works for the account it was made for. */
    public function email(Request $request, User $user, string $hash): RedirectResponse
    {
        abort_unless($request->user()->is($user) && hash_equals(sha1($user->email), $hash), 403);
        $this->verification->confirmEmail($user);

        return redirect()->route('guide.verification.show')->with('status', 'E-mail address confirmed.');
    }

    public function sendCode(Request $request): RedirectResponse
    {
        abort_if($request->user()->phone_verified_at !== null, 403);
        $code = $this->verification->sendPhoneCode($request->user());

        // Demo: no SMS provider, so the code is shown on screen. Never in production.
        return back()->with('status', 'We sent a 6-digit code to '.$request->user()->phone.'.')
            ->with('demo_code', config('booking.demo_mode') && ! app()->isProduction() ? $code : null);
    }

    public function confirmPhone(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $this->verification->confirmPhone($request->user(), $data['code']);

        return back()->with('status', 'Phone number confirmed.');
    }

    public function documents(Request $request): RedirectResponse
    {
        $verification = $request->user()->verification()->firstOrFail();
        $resubmitting = $verification->status === VerificationStatus::NeedsResubmission;
        $photo = ['file', 'mimes:jpg,jpeg,png,heic', 'max:'.config('verification.document_max_kb')];

        $data = $request->validate(
            collect(GuideVerification::DOCUMENTS)->mapWithKeys(fn ($label, $key) => [$key => ['nullable', ...$photo]])->all()
            + ($resubmitting ? [] : [
                'licence_number' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-\/ ]+$/'],
                'licence_expires_at' => ['required', 'date', 'after:today'],
                'city_id' => ['required', 'integer', 'exists:cities,id'],
                'languages' => ['required', 'array', 'min:1'],
                'languages.*' => [Rule::in(config('marketplace.languages'))],
                'is_local_guide' => ['required', 'boolean'],
                'local_city_id' => ['nullable', 'required_if:is_local_guide,1', 'integer', 'exists:cities,id'],
            ]),
            ['licence_expires_at.after' => 'The guide ID card must still be valid. Please check the expiry date.'],
        );

        if (! $resubmitting && ! $data['is_local_guide']) {
            $data['local_city_id'] = null;
        }

        $this->verification->submitDocuments($request->user(), $data, array_filter($request->allFiles(), fn ($key) => isset(GuideVerification::DOCUMENTS[$key]), ARRAY_FILTER_USE_KEY));

        return back()->with('status', 'Documents saved.');
    }

    public function call(Request $request): RedirectResponse
    {
        $data = $request->validate(['slot' => ['required', 'date_format:Y-m-d H:i']]);
        $this->verification->bookCall($request->user(), Carbon::createFromFormat('Y-m-d H:i', $data['slot'])->startOfMinute());

        return redirect()->route('guide.verification.show')->with('status', 'Your video call is booked. We sent you the details.');
    }
}
