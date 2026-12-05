<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\User;
use App\Support\Geo;
use Illuminate\Support\Facades\DB;

/**
 * The booking state machine. Every status change in the app goes through
 * here, so there is one place that guarantees:
 *
 *  - only the transitions listed in BookingStatus are possible,
 *  - each change runs in a database transaction on a locked row, so two
 *    requests at the same moment cannot both win (no double payout),
 *  - everything that happens is written to the evidence log.
 *
 *   booked ─▶ in_progress ─▶ finished ─▶ paid_out
 *     │            │             │
 *     │            └──────┬──────┘
 *     │                   ▼
 *     ├▶ not_started ─▶ dispute ─▶ paid_out | refunded | partial
 *     │        └▶ paid_out | refunded
 *     └▶ cancelled
 */
class Lifecycle
{
    public function __construct(private readonly BookingNotifier $notifier) {}

    /**
     * Run $work on a freshly read, locked copy of the booking.
     *
     * @param  callable(Booking): void  $work
     */
    public function locked(Booking $booking, callable $work): Booking
    {
        return DB::transaction(function () use ($booking, $work) {
            // Re-read with a lock: the status may have changed since the page was loaded.
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $work($locked);

            return $locked;
        });
    }

    /** Stop unless the booking is in one of the given states. */
    public function expect(Booking $booking, BookingStatus ...$allowed): void
    {
        if (! in_array($booking->status, $allowed, true)) {
            throw new BookingException("That is not possible while the booking is \"{$booking->status->label()}\".");
        }
    }

    /**
     * Change the status (and optionally other columns) if the state machine allows it.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function move(Booking $booking, BookingStatus $to, array $attributes = []): void
    {
        if (! $booking->status->canTransitionTo($to)) {
            throw new BookingException("A booking that is \"{$booking->status->label()}\" cannot become \"{$to->label()}\".");
        }

        $booking->forceFill($attributes + ['status' => $to])->save();
    }

    /**
     * Add a line to the evidence log. A GPS point is stored only when the
     * person shared one for this button press; we never track continuously.
     *
     * @param  array<string, mixed>  $details
     */
    public function log(Booking $booking, string $type, ?User $actor = null, array $details = [], ?float $lat = null, ?float $lng = null): BookingEvent
    {
        $hasLocation = $lat !== null && $lng !== null;

        $event = $booking->events()->create([
            'actor_id' => $actor?->id,
            'type' => $type,
            'lat' => $hasLocation ? $lat : null,
            'lng' => $hasLocation ? $lng : null,
            'distance_m' => $hasLocation ? Geo::distanceMeters($lat, $lng, $booking->meeting_lat, $booking->meeting_lng) : null,
            'details' => $details ?: null,
        ]);

        // The important moments are also sent to both sides as a message.
        $this->notifier->notify($booking, $type);

        return $event;
    }
}
