<?php

namespace App\Http\Controllers\Review;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\GuideReport;
use App\Models\VerificationAudit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Expiring licences, suspended guides, open reports and the audit log. */
class MonitoringController extends Controller
{
    public function index(Request $request): View
    {
        $mine = fn () => ApplicationController::visibleTo($request)->with(['user', 'city']);
        $guideIds = ApplicationController::visibleTo($request)->select('user_id');

        return view('review.monitoring', [
            'expiring' => $mine()->where('status', VerificationStatus::Verified)
                ->whereBetween('licence_expires_at', [today(), today()->addDays(60)])->orderBy('licence_expires_at')->get(),
            'expired' => $mine()->where('status', VerificationStatus::LicenceExpired)->orderBy('licence_expires_at')->get(),
            'suspended' => $mine()->where('status', VerificationStatus::Suspended)->get(),
            'reports' => GuideReport::whereIn('guide_id', $guideIds)->whereNull('resolved_at')->with(['guide.verification', 'reporter', 'booking.tour'])->latest()->get(),
        ]);
    }

    /** A report was looked at. Suspending or reinstating the guide is a separate, deliberate step. */
    public function resolveReport(Request $request, GuideReport $report): RedirectResponse
    {
        abort_unless($report->guide->verification !== null, 404);
        Gate::authorize('review', $report->guide->verification);
        $report->update(['resolved_at' => now(), 'resolved_by' => $request->user()->id]);

        return back()->with('status', 'Report closed.');
    }

    public function audit(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'action' => ['nullable', 'string', 'max:40'],
        ]);
        $guideIds = ApplicationController::visibleTo($request)->select('user_id');

        return view('review.audit', [
            'filters' => $filters,
            'actions' => VerificationAudit::whereIn('guide_id', $guideIds)->distinct()->orderBy('action')->pluck('action'),
            'entries' => VerificationAudit::whereIn('guide_id', $guideIds)->with(['guide', 'actor'])
                ->when($filters['action'] ?? null, fn (Builder $q, string $action) => $q->where('action', $action))
                ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->whereHas('guide', fn (Builder $q) => $q->where('name', 'like', "%{$term}%")))
                ->latest('id')->paginate(50)->withQueryString(),
        ]);
    }
}
