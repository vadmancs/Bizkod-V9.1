<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Enums\ComplaintReason;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\User;
use App\Support\Party;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Everything that happens on the day of the tour: arriving, checking in,
 * reporting a problem, and closing the tour.
 */
class TripService
{
    public function __construct(
        private readonly Lifecycle $lifecycle,
        private readonly CheckCode $codes,
        private readonly DisputeService $disputes,
    ) {}

    /**
     * "I've arrived": stores the time and one GPS point. It does not start the
     * tour – it is the proof of "I was there". The guide starts the tour when
     * the guests have arrived (see startByGuide).
     *
     * On a group date the guide meets several bookings at once, so the guide's
     * arrival is written to the log of each of them.
     */
    public function arrive(Booking $booking, User $actor, ?float $lat, ?float $lng, bool $simulated = false): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($actor, $lat, $lng, $simulated) {
            $this->expectCheckinOpen($booking);

            $targets = $actor->id === $booking->tourist_id ? collect([$booking]) : $this->party($booking);
            foreach ($targets as $target) {
                $this->lifecycle->log($target, BookingEvent::ARRIVED, $actor, $simulated ? ['simulated_location' => true] : [], $lat, $lng);
            }
        });
    }

    /**
     * The guide starts the tour. There is no code to type: both sides proved
     * with "I've arrived" (time + GPS point near the meeting point) that they are there.
     *
     *  - Everybody arrived            → the tour starts for all of them.
     *  - Somebody is missing          → only with $force, and only some minutes after the
     *                                   planned start. The tour starts for the guests who are
     *                                   there; a missing guest's booking becomes "did not
     *                                   start" (they can object, like any no-show).
     *  - Nobody arrived               → nothing to start; the timers decide (Deadlines).
     *
     * At the start the guide also counts who really came. The platform's fee is
     * only taken for those people. Without a count, everybody booked is assumed.
     *
     * @param  array<int|string, array{adults?: mixed, children?: mixed}>  $attendance  booking id → people who came
     */
    public function startByGuide(Booking $booking, User $guide, bool $force = false, array $attendance = []): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($guide, $force, $attendance) {
            $this->expectCheckinOpen($booking);

            if (! $booking->hasValidArrival($guide->id)) {
                throw new BookingException('Please press "I\'ve arrived" at the meeting point first.');
            }

            [$here, $missing] = $this->party($booking)->partition(fn (Booking $b) => $b->hasValidArrival($b->tourist_id));

            if ($here->isEmpty()) {
                throw new BookingException('No guest has confirmed arriving yet. If nobody does by '.$booking->checkinClosesAt()->format('H:i').', the tour counts as not started and you are paid unless a guest objects.');
            }
            if ($missing->isNotEmpty() && ! $force) {
                throw new BookingException('Not every guest has arrived yet.');
            }
            if ($missing->isNotEmpty() && now()->lessThan($booking->forceStartAt())) {
                throw new BookingException('Please wait for the missing guests until '.$booking->forceStartAt()->format('H:i:s').'. After that you can start without them.');
            }

            foreach ($here as $present) {
                [$adults, $children] = $this->countFor($present, $attendance[$present->id] ?? []);

                $this->lifecycle->move($present, BookingStatus::InProgress, [
                    'checked_in_at' => now(),
                    'attended_adults' => $adults,
                    'attended_children' => $children,
                ]);
                $this->lifecycle->log($present, BookingEvent::TOUR_STARTED, $guide, [
                    'came' => Party::describe($adults, $children),
                    'booked' => Party::describe($present->adults, $present->children),
                ] + ($missing->isNotEmpty() ? ['started_without_missing_guests' => true] : []));
            }
            foreach ($missing as $absent) {
                $this->lifecycle->move($absent, BookingStatus::NotStarted, [
                    'objection_deadline' => now()->addSeconds(config('booking.noshow_objection')),
                ]);
                $this->lifecycle->log($absent, BookingEvent::NO_SHOW, $guide, ['guide_there' => true, 'tourist_there' => false, 'tour_started_without_them' => true]);
            }
        });
    }

    /**
     * The guide's GPS says "here" but the tourist cannot see them. GPS can be
     * faked, so this is never decided automatically: a person looks at it.
     */
    public function cantFindGuide(Booking $booking, User $tourist): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($tourist) {
            $this->lifecycle->expect($booking, BookingStatus::Booked);

            if (! $booking->hasValidArrival($tourist->id)) {
                throw new BookingException('Please press "I\'ve arrived" at the meeting point first.');
            }
            if (! $booking->hasValidArrival($booking->tour->guide_id)) {
                throw new BookingException('The guide has not confirmed arriving. If they do not by '.$booking->checkinClosesAt()->format('H:i').', you are refunded automatically.');
            }

            $this->lifecycle->move($booking, BookingStatus::NotStarted);
            $this->lifecycle->log($booking, BookingEvent::NO_SHOW, $tourist, ['guide_there' => true, 'tourist_there' => true]);
            $this->disputes->open($booking, 'tourist', ComplaintReason::GuideNotFound);
        });
    }

    /** "The guide says you did not come" – the tourist disagrees. */
    public function objectToNoShow(Booking $booking, User $tourist): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) {
            $this->lifecycle->expect($booking, BookingStatus::NotStarted);
            $this->disputes->open($booking, 'tourist', ComplaintReason::NoShowObjection);
        });
    }

    /**
     * "There is a problem" during the tour. The report made at the moment is
     * stronger evidence than anything said afterwards. The guide is not paid
     * automatically while a report is open.
     */
    public function flagProblem(Booking $booking, User $tourist, ComplaintReason $reason, ?float $lat, ?float $lng): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($tourist, $reason, $lat, $lng) {
            $this->lifecycle->expect($booking, BookingStatus::InProgress);

            $booking->update(['problem_flag' => $reason]);
            $this->lifecycle->log($booking, BookingEvent::PROBLEM_FLAGGED, $tourist, ['reason' => $reason->label()], $lat, $lng);

            // Safety reports are looked at by a person immediately.
            if ($reason === ComplaintReason::Safety) {
                $this->disputes->open($booking, 'tourist', $reason);
            }
        });
    }

    /** It was a misunderstanding (e.g. lost each other in a market) – the tour goes on normally. */
    public function withdrawProblem(Booking $booking, User $tourist): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($tourist) {
            $this->lifecycle->expect($booking, BookingStatus::InProgress);

            $booking->update(['problem_flag' => null]);
            $this->lifecycle->log($booking, BookingEvent::PROBLEM_WITHDRAWN, $tourist);
        });
    }

    /** Best ending: the tourist enters the check-out code from the guide's phone. Proves they were together at the end. */
    public function checkOut(Booking $booking, User $tourist, string $code): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($tourist, $code) {
            $this->lifecycle->expect($booking, BookingStatus::InProgress);
            $this->expectCode($booking, $code);

            $this->finish($booking, 'qr', now());
            $this->lifecycle->log($booking, BookingEvent::CHECKED_OUT, $tourist);
            $this->openDisputeIfFlagged($booking);
        });
    }

    /** The guide ends the tour alone; the tourist then has a longer time to complain. */
    public function endByGuide(Booking $booking, User $guide, ?float $lat, ?float $lng): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($guide, $lat, $lng) {
            $this->lifecycle->expect($booking, BookingStatus::InProgress);

            $this->finish($booking, 'guide', now());
            $this->lifecycle->log($booking, BookingEvent::TOUR_ENDED, $guide, [], $lat, $lng);
            $this->openDisputeIfFlagged($booking);
        });
    }

    /** Nobody closed the tour: it counts as finished at the planned end time. Called by Deadlines. */
    public function closeAutomatically(Booking $booking): void
    {
        $this->lifecycle->expect($booking, BookingStatus::InProgress);

        $this->finish($booking, 'auto', $booking->ends_at);
        $this->lifecycle->log($booking, BookingEvent::AUTO_CLOSED);
        $this->openDisputeIfFlagged($booking);
    }

    /** The tourist answers "Yes, everything was fine": the guide is paid sooner. */
    public function confirmOk(Booking $booking, User $tourist): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($tourist) {
            $this->lifecycle->expect($booking, BookingStatus::Finished);

            $sooner = now()->addSeconds(config('booking.complaint_window.qr'));
            if ($booking->complaint_deadline->greaterThan($sooner)) {
                $booking->update(['complaint_deadline' => $sooner]);
            }
            $this->lifecycle->log($booking, BookingEvent::CONFIRMED_OK, $tourist);
        });
    }

    /** Presentation helper: pretend the tour starts right now. Only exists in demo mode. */
    public function demoStartNow(Booking $booking, User $actor): Booking
    {
        abort_unless(config('booking.demo_mode') && ! app()->isProduction(), 404);

        return $this->lifecycle->locked($booking, function (Booking $booking) use ($actor) {
            $this->lifecycle->expect($booking, BookingStatus::Booked);

            // On a group date everybody starts together, so the whole date moves.
            $booking->slot?->update(['starts_at' => now()]);
            foreach ($this->party($booking) as $member) {
                $member->update(['starts_at' => now(), 'ends_at' => now()->addMinutes($booking->tour->duration_minutes)]);
                $this->lifecycle->log($member, BookingEvent::DEMO_START, $actor);
            }
        });
    }

    // ───────────────────────────── internals ─────────────────────────────

    /**
     * Everybody the guide meets at the same time and place: all open bookings of
     * one group date, or only this booking for a private tour. The rows are
     * locked, and the already locked $booking is reused so there is one copy of it.
     *
     * @return Collection<int, Booking>
     */
    private function party(Booking $booking): Collection
    {
        if ($booking->tour_slot_id === null) {
            return new Collection([$booking]);
        }

        return Booking::query()
            ->where('tour_slot_id', $booking->tour_slot_id)
            ->where('status', BookingStatus::Booked)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->map(fn (Booking $other) => $other->is($booking) ? $booking : $other);
    }

    /**
     * How many of a booking's people came, as counted by the guide. Never more
     * than were booked, and at least one (otherwise the booking is a no-show).
     *
     * @param  array{adults?: mixed, children?: mixed}  $count
     * @return array{0: int, 1: int} adults, children
     */
    private function countFor(Booking $booking, array $count): array
    {
        $adults = (int) ($count['adults'] ?? $booking->adults);
        $children = (int) ($count['children'] ?? $booking->children);

        if ($adults < 0 || $children < 0 || $adults > $booking->adults || $children > $booking->children) {
            throw new BookingException("{$booking->tourist->name} booked {$booking->party()->label()}. You cannot count more people than were booked.");
        }
        if ($adults + $children < 1) {
            throw new BookingException("{$booking->tourist->name} pressed \"I've arrived\", so at least one person of that booking is there.");
        }

        return [$adults, $children];
    }

    private function finish(Booking $booking, string $closedBy, CarbonInterface $closedAt): void
    {
        $this->lifecycle->move($booking, BookingStatus::Finished, [
            'closed_at' => $closedAt,
            'closed_by' => $closedBy,
            'complaint_deadline' => now()->addSeconds($this->complaintWindow($booking, $closedBy)),
        ]);
    }

    /** 2 hours after a joint check-out, 24 hours otherwise, 72 hours for a guide's first tours. */
    private function complaintWindow(Booking $booking, string $closedBy): int
    {
        if ($closedBy === 'qr') {
            return config('booking.complaint_window.qr');
        }

        $completedTours = $booking->tour->guide->guideBookings()->where('bookings.status', BookingStatus::PaidOut)->count();

        return $completedTours < config('booking.new_guide_tours')
            ? config('booking.complaint_window.new_guide')
            : config('booking.complaint_window.button');
    }

    /** A problem reported during the tour and never withdrawn becomes a dispute when the tour ends. */
    private function openDisputeIfFlagged(Booking $booking): void
    {
        if ($booking->problem_flag !== null && $booking->status === BookingStatus::Finished) {
            $this->disputes->open($booking, 'system', $booking->problem_flag, 'Reported during the tour and not resolved.');
        }
    }

    private function expectCheckinOpen(Booking $booking): void
    {
        $this->lifecycle->expect($booking, BookingStatus::Booked);

        if (now()->lessThan($booking->checkinOpensAt())) {
            throw new BookingException('The meeting opens at '.$booking->checkinOpensAt()->format('H:i').' ('.(config('booking.checkin_opens_before') / 60).' minutes before the start).');
        }
        if (now()->greaterThan($booking->checkinClosesAt())) {
            throw new BookingException('The meeting time for this tour is over.');
        }
    }

    private function expectCode(Booking $booking, string $code): void
    {
        if (! $this->codes->isValid($booking, $code)) {
            throw new BookingException('That code is not correct or has expired. Ask the guide to show the current code.');
        }
    }
}
