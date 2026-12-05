<?php

/*
| Rules of the booking and payment flow (see Documents/ "Foglalási és fizetési
| folyamat"). All durations are in seconds.
|
| BOOKING_DEMO_MODE=true shortens the waiting times so the whole flow can be
| shown in a few minutes (a 24-hour complaint window becomes one minute), adds
| a "start this tour now" button and lets you pick a simulated GPS position.
| It must be false on a real server.
*/

$demo = (bool) env('BOOKING_DEMO_MODE', false);

return [

    'demo_mode' => $demo,

    // The tourist pays this on top of the tour price. The guide receives the full tour price.
    'service_fee_rate' => 0.10,

    // The payment provider cannot hold money forever.
    'max_days_ahead' => 60,

    // ── Meeting and check-in ──────────────────────────────────────────
    'checkin_opens_before' => 15 * 60,
    'checkin_closes_after' => $demo ? 60 : 30 * 60,
    'arrival_radius_m' => 150,          // "was there" = this close to the meeting point
    'code_rotation' => 30,              // the QR / 6-digit code changes this often

    // ── After the tour ────────────────────────────────────────────────
    // How long the tourist can complain before the guide is paid.
    'complaint_window' => [
        'qr' => $demo ? 30 : 2 * 3600,           // both checked out together
        'button' => $demo ? 60 : 24 * 3600,      // guide pressed "End tour"
        'new_guide' => $demo ? 90 : 72 * 3600,   // guide's first tours, without QR check-out
    ],
    'new_guide_tours' => 3,
    'auto_close_after_end' => $demo ? 60 : 2 * 3600,   // nobody closed the tour
    'noshow_objection' => $demo ? 60 : 2 * 3600,       // tourist may object to "did not come"

    // ── Cancellation by the tourist (hours before the start) ──────────
    'full_refund_hours' => 48,          // earlier than this: everything back
    'half_refund_hours' => 24,          // earlier than this: half of the tour price back

    // A guide with this many cancellations in this many days gets no new bookings.
    'guide_cancellation_limit' => ['count' => 3, 'days' => 90],

    // ── Disputes ──────────────────────────────────────────────────────
    'agreement_hours' => 24,            // guide and tourist may settle between themselves
    'admin_decision_hours' => 72,
    'admin_review_over_cents' => 20000, // above €200 a person always decides

    // GPS points are deleted this many days after a booking is closed.
    'location_retention_days' => 30,

];
