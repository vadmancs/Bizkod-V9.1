<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Enums\ComplaintReason;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\User;
use Carbon\CarbonInterface;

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
     * tour – it is the proof of "I was there" if the two do not find each other.
     */
    public function arrive(Booking $booking, User $actor, ?float $lat, ?float $lng, bool $simulated = false): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($actor, $lat, $lng, $simulated) {
            $this->expectCheckinOpen($booking);
            $this->lifecycle->log($booking, BookingEvent::ARRIVED, $actor, $simulated ? ['simulated_location' => true] : [], $lat, $lng);
        });
    }

    /** The tourist enters (or scans) the code from the guide's phone: the tour starts. */
    public function checkIn(Booking $booking, User $tourist, string $code): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($tourist, $code) {
            $this->expectCheckinOpen($booking);
            $this->expectCode($booking, CheckCode::CHECK_IN, $code);

            $this->lifecycle->move($booking, BookingStatus::InProgress, ['checked_in_at' => now()]);
            $this->lifecycle->log($booking, BookingEvent::CHECKED_IN, $tourist);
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

    /** Best ending: the tourist enters the check-out code. Proves they were together at the end. */
    public function checkOut(Booking $booking, User $tourist, string $code): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($tourist, $code) {
            $this->lifecycle->expect($booking, BookingStatus::InProgress);
            $this->expectCode($booking, CheckCode::CHECK_OUT, $code);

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

            $booking->update(['starts_at' => now(), 'ends_at' => now()->addMinutes($booking->tour->duration_minutes)]);
            $this->lifecycle->log($booking, BookingEvent::DEMO_START, $actor);
        });
    }

    // ───────────────────────────── internals ─────────────────────────────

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
            throw new BookingException('Check-in opens at '.$booking->checkinOpensAt()->format('H:i').' ('.(config('booking.checkin_opens_before') / 60).' minutes before the start).');
        }
        if (now()->greaterThan($booking->checkinClosesAt())) {
            throw new BookingException('The check-in time for this tour is over.');
        }
    }

    private function expectCode(Booking $booking, string $purpose, string $code): void
    {
        if (! $this->codes->isValid($booking, $purpose, $code)) {
            throw new BookingException('That code is not correct or has expired. Ask the guide to show the current code.');
        }
    }
}
