<?php

namespace App\Http\Controllers\Review;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\GuideVerification;
use App\Services\DocumentVault;
use App\Services\Verification\VerificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Guide applications, for admins (all cities) and agencies (their own city).
 * Every action checks the "review" policy.
 */
class ApplicationController extends Controller
{
    public function __construct(private readonly VerificationService $verification) {}

    /** The applications this reviewer is responsible for. */
    public static function visibleTo(Request $request): Builder
    {
        $user = $request->user();

        return GuideVerification::query()->when(! $user->isAdmin(), fn (Builder $q) => $q
            ->whereNotNull('city_id')->where('city_id', $user->agency?->city_id ?? 0));
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(VerificationStatus::class)],
            'city' => ['nullable', 'integer'],
        ]);

        $applications = self::visibleTo($request)
            ->with(['user', 'city', 'call'])
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['city'] ?? null, fn (Builder $q, $city) => $q->where('city_id', $city))
            // Waiting for a decision first, then the newest.
            ->orderByRaw('CASE WHEN status IN (?, ?, ?) THEN 0 ELSE 1 END', ['call_booked', 'documents_uploaded', 'needs_resubmission'])
            ->latest('submitted_at')->latest('id')
            ->paginate(30)->withQueryString();

        return view('review.applications.index', [
            'applications' => $applications,
            'filters' => $filters,
            'statuses' => VerificationStatus::cases(),
            'cities' => City::whereIn('id', self::visibleTo($request)->select('city_id'))->orderBy('name')->get(),
            'counts' => self::visibleTo($request)->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(GuideVerification $verification): View
    {
        Gate::authorize('review', $verification);
        $verification->load(['user.consents', 'city', 'localCity', 'call.host', 'decider']);

        // Short-lived signed links: the photos have no permanent address.
        $links = collect($verification->documents ?? [])->map(fn ($document, string $key) => URL::temporarySignedRoute(
            'review.applications.document', now()->addMinutes(config('verification.document_link_minutes')), [$verification, $key]
        ));

        return view('review.applications.show', [
            'verification' => $verification,
            'guide' => $verification->user,
            'links' => $links,
            'audit' => $verification->user->verificationAudits()->with('actor')->latest('id')->limit(40)->get(),
        ]);
    }

    /** One uploaded photo, decrypted for a reviewer. The link is signed and expires after a few minutes. */
    public function document(GuideVerification $verification, string $key, DocumentVault $vault): Response
    {
        Gate::authorize('review', $verification);
        abort_unless($verification->hasDocument($key), 404);

        $document = $verification->documents[$key];
        $content = $vault->read($document) ?? abort(404);

        return response($content, 200, [
            'Content-Type' => in_array($document['mime'], ['image/jpeg', 'image/png', 'image/heic', 'image/heif'], true) ? $document['mime'] : 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.$key.'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function save(Request $request, GuideVerification $verification): RedirectResponse
    {
        Gate::authorize('review', $verification);
        $data = $request->validate([
            'checklist' => ['nullable', 'array'],
            'checklist.*' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->verification->saveReview($verification, $request->user(), array_map('boolval', $data['checklist'] ?? []), $data['notes'] ?? null);

        return back()->with('status', 'Checks and notes saved.');
    }

    public function approve(Request $request, GuideVerification $verification): RedirectResponse
    {
        Gate::authorize('review', $verification);
        $this->verification->approve($verification, $request->user());

        return back()->with('status', 'Approved. The guide was told and the ID photos were deleted.');
    }

    public function reject(Request $request, GuideVerification $verification): RedirectResponse
    {
        Gate::authorize('review', $verification);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->verification->reject($verification, $request->user(), $data['reason']);

        return back()->with('status', 'Rejected. The guide was told the reason and the ID photos were deleted.');
    }

    public function askForDocument(Request $request, GuideVerification $verification): RedirectResponse
    {
        Gate::authorize('review', $verification);
        $data = $request->validate([
            'document' => ['required', Rule::in(array_keys(GuideVerification::DOCUMENTS))],
            'message' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        $this->verification->askForDocument($verification, $request->user(), $data['document'], $data['message']);

        return back()->with('status', 'The guide was asked for a new photo.');
    }

    public function ministry(Request $request, GuideVerification $verification): RedirectResponse
    {
        Gate::authorize('review', $verification);
        $this->verification->confirmByMinistry($verification, $request->user());

        return back()->with('status', 'Marked as confirmed by the Ministry.');
    }

    public function suspend(Request $request, GuideVerification $verification): RedirectResponse
    {
        Gate::authorize('review', $verification);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->verification->suspend($verification, $request->user(), $data['reason']);

        return back()->with('status', 'Suspended. The guide\'s tours are hidden.');
    }

    public function reinstate(Request $request, GuideVerification $verification): RedirectResponse
    {
        Gate::authorize('review', $verification);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->verification->reinstate($verification, $request->user(), $data['note'] ?? null);

        return back()->with('status', 'The guide is active again.');
    }
}
