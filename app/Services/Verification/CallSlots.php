<?php

namespace App\Services\Verification;

use App\Enums\UserRole;
use App\Models\City;
use App\Models\User;
use App\Models\VerificationCall;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The free 5-minute video-call slots a guide can pick from.
 * They are cut out of the weekly hours each reviewer set, minus blocked days
 * and minus slots that are already taken.
 */
class CallSlots
{
    /**
     * Reviewers responsible for a city: every admin, and the agency of that city.
     *
     * @return Collection<int, User>
     */
    public function hostsFor(?City $city): Collection
    {
        return User::query()
            ->where(fn ($q) => $q
                ->where('role', UserRole::Admin)
                ->orWhere(fn ($q) => $q->where('role', UserRole::Agency)
                    ->whereHas('agency', fn ($q) => $q->whereNotNull('city_id')->where('city_id', $city?->id))))
            ->orderBy('id')
            ->get();
    }

    /**
     * Free slots, grouped by day ("2026-12-07" → list of slots).
     *
     * @return Collection<string, Collection<int, array{host_id: int, starts_at: CarbonInterface}>>
     */
    public function free(?City $city): Collection
    {
        $hosts = $this->hostsFor($city)->pluck('id');
        $length = config('verification.call_minutes');
        $earliest = now()->addMinutes(config('verification.call_lead_minutes'));
        $lastDay = today()->addDays(config('verification.call_days_ahead'));

        $hours = DB::table('call_availabilities')->whereIn('user_id', $hosts)->get()->groupBy('weekday');
        $blocked = DB::table('call_blocked_days')->whereIn('user_id', $hosts)->whereBetween('day', [today(), $lastDay])->get()
            ->map(fn ($row) => $row->user_id.'|'.Carbon::parse($row->day)->toDateString())->flip();
        $taken = VerificationCall::whereIn('host_id', $hosts)->where('starts_at', '>=', today())->get()
            ->map(fn (VerificationCall $call) => $call->host_id.'|'.$call->starts_at->format('Y-m-d H:i'))->flip();

        $slots = collect();
        for ($day = today(); $day->lte($lastDay); $day = $day->copy()->addDay()) {
            $seen = [];   // one slot per time, even when two reviewers are free
            foreach ($hours->get($day->dayOfWeekIso, []) as $row) {
                if ($blocked->has($row->user_id.'|'.$day->toDateString())) {
                    continue;
                }
                $end = $day->copy()->setTimeFromTimeString($row->ends);
                for ($start = $day->copy()->setTimeFromTimeString($row->starts); $start->copy()->addMinutes($length)->lte($end); $start = $start->copy()->addMinutes($length)) {
                    $key = $start->format('H:i');
                    if ($start->lt($earliest) || isset($seen[$key]) || $taken->has($row->user_id.'|'.$start->format('Y-m-d H:i'))) {
                        continue;
                    }
                    $seen[$key] = ['host_id' => (int) $row->user_id, 'starts_at' => $start];
                }
            }
            if ($seen !== []) {
                ksort($seen);
                $slots->put($day->toDateString(), collect(array_values($seen)));
            }
        }

        return $slots;
    }

    /** The reviewer who is free at exactly this time, or null. */
    public function hostAt(?City $city, CarbonInterface $startsAt): ?int
    {
        $slot = $this->free($city)->get($startsAt->toDateString(), collect())
            ->first(fn (array $slot) => $slot['starts_at']->equalTo($startsAt));

        return $slot['host_id'] ?? null;
    }
}
