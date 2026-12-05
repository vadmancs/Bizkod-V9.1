<?php

/*
| Guide verification rules (docs/guide-onboarding-spec.md).
*/
return [
    // Version ids of the texts a guide agrees to. Change the id when a text changes.
    'texts' => [
        'guide_declaration' => '2026-12-v1',
        'terms' => '2026-12-v1',
        'ministry_consent' => '2026-12-v1',
        'guide_terms' => '2026-12-v1',
    ],

    'phone_pattern' => '/^\+381[0-9]{8,9}$/',     // Serbian numbers
    'phone_code_minutes' => 10,                    // how long an SMS code is valid
    'phone_resend_seconds' => 60,
    'email_link_hours' => 24,

    'document_max_kb' => 10240,                    // 10 MB per photo
    'document_link_minutes' => 5,                  // signed links for reviewers are short-lived

    'call_minutes' => 5,
    'call_days_ahead' => 14,
    'call_lead_minutes' => 30,                     // a slot must be at least this far in the future
    'reschedule_hours' => 2,
    'call_reminder_minutes' => 60,

    'licence_reminder_days' => [60, 14],
];
