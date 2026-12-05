<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\BadgeApplication;
use App\Services\Outbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** An agency gives its badge of approval to guides it trusts, and can take it back. */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $agency = $request->user()->agency()->with('city')->firstOrFail();

        return view('agency.dashboard', [
            'agency' => $agency,
            'pending' => $agency->applications()->where('status', 'pending')->with(['guide.guideProfile.city', 'guide.verification'])->oldest()->get(),
            'badges' => $agency->badges()->with(['guide.guideProfile.city', 'guide.verification'])->latest('granted_at')->get(),
            'tourCount' => DB::table('tours')->where('agency_id', $agency->id)->count(),
        ]);
    }

    public function decide(Request $request, BadgeApplication $application, Outbox $outbox): RedirectResponse
    {
        // Only requests sent to this agency.
        $agency = $request->user()->agency;
        abort_unless($agency && $application->agency_id === $agency->id, 403);
        abort_unless($application->status === 'pending', 422, 'This request was already answered.');

        $data = $request->validate(['decision' => ['required', 'in:approved,rejected']]);

        DB::transaction(function () use ($application, $agency, $data) {
            $application->update(['status' => $data['decision'], 'decided_at' => now()]);
            if ($data['decision'] === 'approved') {
                Badge::firstOrCreate(['guide_id' => $application->guide_id, 'agency_id' => $agency->id], ['granted_at' => now()]);
            }
        });

        $outbox->email($application->guide, $data['decision'] === 'approved' ? "{$agency->name} approved your badge" : "{$agency->name} did not approve your badge request",
            $data['decision'] === 'approved' ? 'The badge is now shown on your profile and your tours.' : 'You can ask again later.');

        return back()->with('status', $data['decision'] === 'approved' ? 'Badge granted.' : 'Request declined.');
    }

    public function revoke(Request $request, Badge $badge): RedirectResponse
    {
        abort_unless($badge->agency_id === $request->user()->agency?->id, 403);

        DB::transaction(function () use ($badge) {
            BadgeApplication::where('guide_id', $badge->guide_id)->where('agency_id', $badge->agency_id)->delete();
            $badge->delete();
        });

        return back()->with('status', 'Badge taken back.');
    }
}
