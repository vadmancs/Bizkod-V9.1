<?php

namespace App\Services\Guide;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Tour;
use App\Models\TourSlot;
use App\Models\User;
use App\Support\Geo;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The guide's agenda for one day, and the month overview.
 *
 * A "run" is one start of a tour: a private booking, or one date of a group
 * tour with all its bookings. For every run the plan says where to be when:
 * the stops in order, how long at each one, and the walk to the next.
 */
class DayPlan
{
    /** Walking speed used for estimates: 4.5 km/h. */
    private const METRES_PER_MINUTE = 75;

    /**
     * @return Collection<int, array<string, mixed>> runs in the order of the day
     */
    public function runs(User $guide, CarbonInterface $day): Collection
    {
        $bookings = $guide->guideBookings()
            ->whereDate('starts_at', $day)
            ->where('bookings.status', '!=', BookingStatus::Cancelled)
            ->with(['tourist', 'payment', 'tour.stops', 'tour.city'])
            ->orderBy('starts_at')->get();

        $slots = TourSlot::whereIn('tour_id', $guide->tours()->select('id'))->whereDate('starts_at', $day)->with(['tour.stops', 'tour.city'])->get();

        $runs = collect();

        // Group dates – also the ones nobody has booked yet.
        foreach ($slots as $slot) {
            $runs->push($this->run($slot->tour, $slot->starts_at, $bookings->where('tour_slot_id', $slot->id)->values(), $slot));
        }
        // Private bookings.
        foreach ($bookings->whereNull('tour_slot_id') as $booking) {
            $runs->push($this->run($booking->tour, $booking->starts_at, collect([$booking])));
        }

        $runs = $runs->sortBy('starts_at')->values();

        // "Where to go next": the way from the end of one tour to the start of the next.
        return $runs->map(function (array $run, int $i) use ($runs) {
            $next = $runs->get($i + 1);
            if ($next !== null) {
                $metres = Geo::distanceMeters($run['end_point']['lat'], $run['end_point']['lng'], $next['meeting']['lat'], $next['meeting']['lng']);
                $gap = (int) round($run['ends_at']->diffInMinutes($next['starts_at'], false));
                $walk = (int) ceil($metres / self::METRES_PER_MINUTE);
                $run['then'] = [
                    'title' => $next['tour']->title, 'starts_at' => $next['starts_at'], 'meeting' => $next['meeting']['name'],
                    'metres' => $metres, 'walk_minutes' => $walk, 'gap_minutes' => $gap,
                    'tight' => $gap < $walk + 10,   // less than ten minutes to spare
                ];
            }

            return $run;
        });
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<string, mixed>
     */
    private function run(Tour $tour, CarbonInterface $startsAt, Collection $bookings, ?TourSlot $slot = null): array
    {
        $endsAt = $startsAt->copy()->addMinutes($tour->duration_minutes);
        $first = $bookings->first();
        // A booking remembers its own meeting point; an unbooked group date uses the tour's first stop.
        $meeting = $first
            ? ['name' => $first->meeting_name, 'lat' => $first->meeting_lat, 'lng' => $first->meeting_lng]
            : $tour->meetingPoint();
        $stops = $this->schedule($tour, $startsAt);
        $last = $stops->last();

        return [
            'tour' => $tour,
            'slot' => $slot,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'bookings' => $bookings,
            'adults' => $bookings->sum('adults'),
            'children' => $bookings->sum('children'),
            'babies' => $bookings->sum('babies'),
            'payout_cents' => $bookings->sum(fn (Booking $b) => $b->payment?->isSettled() ? $b->payment->transferred_cents : $b->expectedPayoutCents()),
            'meeting' => $meeting,
            'stops' => $stops,
            'end_point' => $last ? ['lat' => $last['lat'], 'lng' => $last['lng']] : $meeting,
            'state' => match (true) {
                $bookings->isEmpty() => 'empty',
                now()->lt($startsAt) => 'upcoming',
                now()->lt($endsAt) => 'now',
                default => 'done',
            },
        ];
    }

    /**
     * The stops with clock times. Walking time comes from the distance between
     * two stops. The time at a stop is what the guide planned for it; stops
     * without a plan share the remaining time equally.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function schedule(Tour $tour, CarbonInterface $startsAt): Collection
    {
        $stops = $tour->stops->values();
        if ($stops->isEmpty()) {
            return collect();
        }

        $walks = $stops->map(fn ($stop, int $i) => ($next = $stops->get($i + 1))
            ? Geo::distanceMeters($stop->lat, $stop->lng, $next->lat, $next->lng)
            : null);
        $walkMinutes = $walks->map(fn (?int $metres) => $metres === null ? 0 : (int) ceil($metres / self::METRES_PER_MINUTE));

        $planned = $stops->map(fn ($stop) => $stop->pivot->minutes);
        $unplanned = $planned->filter(fn ($minutes) => $minutes === null)->count();
        $left = $tour->duration_minutes - $walkMinutes->sum() - $planned->filter()->sum();
        $share = $unplanned > 0 ? max(5, intdiv(max(0, $left), $unplanned)) : 0;

        $clock = $startsAt->copy();

        return $stops->map(function ($stop, int $i) use (&$clock, $planned, $share, $walks, $walkMinutes) {
            $minutes = $planned[$i] ?? $share;
            $row = [
                'name' => $stop->name, 'lat' => (float) $stop->lat, 'lng' => (float) $stop->lng,
                'arrive' => $clock->copy(), 'minutes' => $minutes, 'planned' => $planned[$i] !== null,
                'leave' => $clock->copy()->addMinutes($minutes),
                'walk_metres' => $walks[$i], 'walk_minutes' => $walkMinutes[$i],
            ];
            $clock = $clock->copy()->addMinutes($minutes + $walkMinutes[$i]);

            return $row;
        });
    }

    /**
     * Month overview: for every day, how many tours and guests.
     *
     * @return array<string, array{runs: int, guests: int}> keyed by "Y-m-d"
     */
    public function month(User $guide, CarbonInterface $month): array
    {
        $from = $month->copy()->startOfMonth()->startOfWeek();
        $to = $month->copy()->endOfMonth()->endOfWeek();
        $days = [];

        $bookings = $guide->guideBookings()->whereBetween('starts_at', [$from, $to])->where('bookings.status', '!=', BookingStatus::Cancelled)
            ->get(['bookings.id', 'bookings.starts_at', 'bookings.tour_slot_id', 'bookings.adults', 'bookings.children']);
        foreach ($bookings->groupBy(fn (Booking $b) => $b->starts_at->toDateString()) as $date => $onDay) {
            $days[$date] = [
                // A group date counts once, however many bookings it has.
                'runs' => $onDay->whereNull('tour_slot_id')->count() + $onDay->whereNotNull('tour_slot_id')->unique('tour_slot_id')->count(),
                'guests' => $onDay->sum('adults') + $onDay->sum('children'),
            ];
        }

        // Group dates without bookings still need the guide's attention.
        $empty = TourSlot::whereIn('tour_id', $guide->tours()->select('id'))->whereBetween('starts_at', [$from, $to])->where('booked', 0)->get();
        foreach ($empty as $slot) {
            $date = $slot->starts_at->toDateString();
            $days[$date] ??= ['runs' => 0, 'guests' => 0];
            $days[$date]['open'] = ($days[$date]['open'] ?? 0) + 1;
        }

        return $days;
    }
}
