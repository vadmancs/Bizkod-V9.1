<?php

namespace App\Http\Controllers\Guide;

use App\Http\Controllers\Controller;
use App\Services\Booking\Deadlines;
use App\Services\Guide\DayPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The guide's home: a month of bookings, the agenda of one day, and the working hours. */
class CalendarController extends Controller
{
    public function index(Request $request, DayPlan $plan, Deadlines $deadlines): View
    {
        $data = $request->validate([
            'day' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $deadlines->process();

        $guide = $request->user();
        $day = isset($data['day']) ? Carbon::createFromFormat('Y-m-d', $data['day'])->startOfDay() : today();
        $month = isset($data['month']) ? Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth() : $day->copy()->startOfMonth();
        $runs = $plan->runs($guide, $day);

        return view('guide.calendar', [
            'day' => $day,
            'month' => $month,
            'days' => $plan->month($guide, $month),
            'runs' => $runs,
            'next' => $day->isToday() ? $runs->first(fn (array $run) => $run['state'] !== 'empty' && $run['ends_at']->isFuture()) : null,
            'hours' => $guide->availabilities->keyBy('weekday'),
            'daysOff' => $guide->daysOff()->where('day', '>=', today())->orderBy('day')->get(),
            'offDates' => $guide->daysOff()->pluck('day')->map->toDateString()->flip(),
            // Points for the small map of the day (trip map script reads them).
            'markers' => $runs->flatMap(fn (array $run) => $run['stops']->isNotEmpty()
                ? $run['stops']->map(fn (array $stop) => ['lat' => $stop['lat'], 'lng' => $stop['lng'], 'title' => $stop['arrive']->format('H:i').' · '.$stop['name'], 'subtitle' => $run['tour']->title, 'url' => route('guide.tours.edit', $run['tour'])])
                : [['lat' => (float) $run['meeting']['lat'], 'lng' => (float) $run['meeting']['lng'], 'title' => $run['starts_at']->format('H:i').' · '.$run['meeting']['name'], 'subtitle' => $run['tour']->title, 'url' => route('guide.tours.edit', $run['tour'])]]
            )->values(),
        ]);
    }

    /** A plain, printer-friendly sheet of one day: route, times and a guest list with boxes to tick. */
    public function print(Request $request, DayPlan $plan): View
    {
        $data = $request->validate(['day' => ['nullable', 'date_format:Y-m-d']]);
        $day = isset($data['day']) ? Carbon::createFromFormat('Y-m-d', $data['day'])->startOfDay() : today();

        return view('guide.day-sheet', [
            'guide' => $request->user(),
            'day' => $day,
            'runs' => $plan->runs($request->user(), $day)->filter(fn (array $run) => $run['state'] !== 'empty')->values(),
        ]);
    }

    /** Weekly working hours. Private tours can only be booked inside them. */
    public function hours(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'days' => ['array'],
            'days.*.starts' => ['nullable', 'date_format:H:i', 'required_with:days.*.ends'],
            'days.*.ends' => ['nullable', 'date_format:H:i', 'required_with:days.*.starts', 'after:days.*.starts'],
        ]);
        $guide = $request->user();

        DB::transaction(function () use ($guide, $data) {
            $guide->availabilities()->delete();
            foreach ($data['days'] ?? [] as $weekday => $hours) {
                if (in_array((int) $weekday, range(1, 7), true) && ! empty($hours['starts'])) {
                    $guide->availabilities()->create(['weekday' => (int) $weekday, 'starts' => $hours['starts'], 'ends' => $hours['ends']]);
                }
            }
        });

        return back()->with('status', 'Working hours saved.');
    }

    public function dayOff(Request $request): RedirectResponse
    {
        $data = $request->validate(['day' => ['required', 'date', 'after_or_equal:today']]);
        $request->user()->daysOff()->firstOrCreate(['day' => Carbon::parse($data['day'])->toDateString()]);

        return back()->with('status', 'Day off saved. Existing bookings on that day stay – cancel them yourself if you cannot come.');
    }

    public function removeDayOff(Request $request, int $dayOff): RedirectResponse
    {
        // Looked up through the signed-in guide, so nobody can remove another guide's day.
        $request->user()->daysOff()->whereKey($dayOff)->delete();

        return back()->with('status', 'Day opened again.');
    }
}
