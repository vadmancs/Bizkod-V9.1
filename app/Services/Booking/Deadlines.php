<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingEvent;
use Illuminate\Support\Facades\Cache;

/**
 * The timers of the booking flow. `php artisan bookings:process-deadlines`
 * runs this every minute; an open booking page also asks for its own booking,
 * so a presentation works even when the scheduler is not running.
 *
 * Each step re-checks the status on a locked row, so it is safe to run twice.
 */
class Deadlines
{
    public function __construct(
        private readonly Lifecycle $lifecycle,
        private readonly Settlement $settlement,
        private readonly TripService $trips,
    ) {}

    /** Set while the demo data is being created (see DemoSeeder). */
    public const SEEDING = 'demo-data-is-being-created';

    /**
     * What pages and the scheduler call: process(), unless the demo data is
     * being created right now. The seeder replays past bookings step by step
     * with the clock set back; a page that is open in some browser must not
     * "close" those half-made bookings with the real time in between.
     *
     * @return int number of bookings that moved on
     */
    public function tick(?Booking $only = null): int
    {
        return Cache::has(self::SEEDING) ? 0 : $this->process($only);
    }

    /** @return int number of bookings that moved on */
    public function process(?Booking $only = null): int
    {
        $due = fn (BookingStatus $status) => Booking::query()
            ->where('status', $status)
            ->when($only, fn ($q) => $q->whereKey($only->id));

        $moved = 0;

        // 1. The meeting window ended and the guide did not start the tour → who was there?
        $due(BookingStatus::Booked)
            ->where('starts_at', '<', now()->subSeconds(config('booking.checkin_closes_after')))
            ->each(function (Booking $booking) use (&$moved) {
                $this->lifecycle->locked($booking, function (Booking $booking) {
                    if ($booking->status === BookingStatus::Booked) {
                        $this->decideNoShow($booking);
                    }
                });
                $moved++;
            });

        // 2. "Tourist did not come" and nobody objected in time → the guide is paid.
        $due(BookingStatus::NotStarted)
            ->where('objection_deadline', '<', now())
            ->each(function (Booking $booking) use (&$moved) {
                $this->lifecycle->locked($booking, function (Booking $booking) {
                    if ($booking->status === BookingStatus::NotStarted) {
                        $this->settlement->payOutGuide($booking, 'The tourist did not come and did not object');
                    }
                });
                $moved++;
            });

        // 3. Nobody closed the tour → it ends at the planned time.
        $due(BookingStatus::InProgress)
            ->where('ends_at', '<', now()->subSeconds(config('booking.auto_close_after_end')))
            ->each(function (Booking $booking) use (&$moved) {
                $this->lifecycle->locked($booking, function (Booking $booking) {
                    if ($booking->status === BookingStatus::InProgress) {
                        $this->trips->closeAutomatically($booking);
                    }
                });
                $moved++;
            });

        // 4. The complaint window passed without a complaint → the guide is paid.
        $due(BookingStatus::Finished)
            ->where('complaint_deadline', '<', now())
            ->each(function (Booking $booking) use (&$moved) {
                $this->lifecycle->locked($booking, function (Booking $booking) {
                    if ($booking->status === BookingStatus::Finished) {
                        $this->settlement->payOutGuide($booking, 'Complaint window passed without a complaint');
                    }
                });
                $moved++;
            });

        return $moved;
    }

    /**
     * Whoever would receive money has to prove they were there.
     *
     *   guide cannot prove it          → tourist refunded
     *   both were there, did not meet  → tourist refunded (finding the guest is the guide's job)
     *   only the guide was there       → guide is paid, unless the tourist objects in time
     */
    private function decideNoShow(Booking $booking): void
    {
        $guideThere = $booking->hasValidArrival($booking->tour->guide_id);
        $touristThere = $booking->hasValidArrival($booking->tourist_id);

        $this->lifecycle->move($booking, BookingStatus::NotStarted, [
            'objection_deadline' => now()->addSeconds(config('booking.noshow_objection')),
        ]);
        $this->lifecycle->log($booking, BookingEvent::NO_SHOW, null, ['guide_there' => $guideThere, 'tourist_there' => $touristThere]);

        if (! $guideThere) {
            $this->settlement->refundTourist($booking, 'The guide did not confirm being at the meeting point');
        } elseif ($touristThere) {
            $this->settlement->refundTourist($booking, 'Both were at the meeting point but did not meet');
        }
        // Otherwise: stays "did not start" until the objection deadline (step 2 above).
    }

    /** Privacy: remove GPS points of bookings that have been closed for a while. */
    public function purgeOldLocations(): int
    {
        return BookingEvent::query()
            ->whereNotNull('lat')
            ->whereHas('booking', fn ($q) => $q
                ->whereIn('status', [BookingStatus::Cancelled, BookingStatus::PaidOut, BookingStatus::Refunded, BookingStatus::Partial])
                ->where('updated_at', '<', now()->subDays(config('booking.location_retention_days'))))
            ->update(['lat' => null, 'lng' => null]);
    }
}
