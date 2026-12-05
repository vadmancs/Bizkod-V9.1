<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\Controller;
use App\Models\VerificationCall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The reviewer's own call calendar: weekly hours, days off and booked calls. */
class CallController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('review.calls', [
            'hours' => DB::table('call_availabilities')->where('user_id', $user->id)->get()->keyBy('weekday'),
            'blocked' => DB::table('call_blocked_days')->where('user_id', $user->id)->where('day', '>=', today())->orderBy('day')->get(),
            'upcoming' => VerificationCall::where('host_id', $user->id)->where('starts_at', '>=', now()->subMinutes(30))->with('guide.verification')->orderBy('starts_at')->get(),
        ]);
    }

    /** Replace the weekly hours. A weekday without times means "no calls that day". */
    public function hours(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'days' => ['array'],
            'days.*.starts' => ['nullable', 'date_format:H:i', 'required_with:days.*.ends'],
            'days.*.ends' => ['nullable', 'date_format:H:i', 'required_with:days.*.starts', 'after:days.*.starts'],
        ]);

        $rows = collect($data['days'] ?? [])
            ->filter(fn ($day, $weekday) => in_array((int) $weekday, range(1, 7), true) && ! empty($day['starts']))
            ->map(fn ($day, $weekday) => ['user_id' => $request->user()->id, 'weekday' => (int) $weekday, 'starts' => $day['starts'], 'ends' => $day['ends']])
            ->values()->all();

        DB::transaction(function () use ($request, $rows) {
            DB::table('call_availabilities')->where('user_id', $request->user()->id)->delete();
            DB::table('call_availabilities')->insert($rows);
        });

        return back()->with('status', 'Call hours saved.');
    }

    public function block(Request $request): RedirectResponse
    {
        $data = $request->validate(['day' => ['required', 'date', 'after_or_equal:today']]);
        DB::table('call_blocked_days')->insertOrIgnore(['user_id' => $request->user()->id, 'day' => $data['day']]);

        return back()->with('status', 'Day blocked. Calls that are already booked on that day stay.');
    }

    public function unblock(Request $request, int $day): RedirectResponse
    {
        // Only the reviewer's own rows can be removed.
        DB::table('call_blocked_days')->where('user_id', $request->user()->id)->where('id', $day)->delete();

        return back()->with('status', 'Day opened again.');
    }
}
