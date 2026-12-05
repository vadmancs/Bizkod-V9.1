<?php

/*
| Rules of the booking and payment flow (see Documents/ "Foglalási és fizetési
| folyamat"). All durations are in seconds.
|
| BOOKING_DEMO_MODE=true shortens the waiting times so the whole flow can be
| shown in a few minutes (a 24-hour complaint window becomes one minute), adds
| a "move the start time to now" button and lets you pick a simulated GPS position.
| It must be false on a real server.
*/

$demo = (bool) env('BOOKING_DEMO_MODE', false);

return [

    'demo_mode' => $demo,

    // ── Prices ────────────────────────────────────────────────────────
    // Every tour price is per adult. Children get this discount, babies are free.
    'child_discount' => 0.50,
    'child_ages' => '3–12 years',
    'baby_ages' => '0–2 years',
    'max_babies' => 4,                  // per booking; babies do not take a place

    // The platform's fee. The GUIDE pays it out of the payout, and only for the
    // people who really came (counted when the tour starts). The tourist pays no fee.
    'platform_fee_rate' => 0.10,

    // Nothing is charged at booking: the amount is reserved on the card and
    // charged when the tour is done. A reservation cannot be kept forever.
    'max_days_ahead' => 60,

    // ── Meeting and check-in ──────────────────────────────────────────
    'checkin_opens_before' => 15 * 60,
    'checkin_closes_after' => $demo ? 60 : 30 * 60,
    'arrival_radius_m' => 150,          // "was there" = this close to the meeting point
    // The guide starts the tour when every guest pressed "I've arrived". This long
    // after the planned start the guide may start without the guests who are missing.
    'force_start_after' => $demo ? 20 : 10 * 60,
    'code_rotation' => 30,              // the check-out code (QR / 6 digits) changes this often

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
