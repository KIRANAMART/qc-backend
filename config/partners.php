<?php

declare(strict_types=1);

/*
 * Partners module (vendors). Rules: docs/vendor-applications.md, docs/vendor-registration.md
 */
return [
    // Status page of a vendor application on the vendor portal, linked in SMS and email.
    'application_url' => env('VENDOR_APPLICATION_URL', 'http://localhost:3300/application'),

    // Registration (KAN-316). Defaults from the wireframes VND-W3 (KAN-312).
    'registration' => [
        // The session after the SMS code ends after 8 hours without a request, and after 7 days at the latest.
        'session_idle_minutes' => (int) env('VENDOR_APPLICANT_IDLE_MINUTES', 480),
        'session_days' => 7,
        // Applications nobody sent are deleted with their files, this long after the last save.
        'draft_days' => 30,
        // FSSAI and drug licence must be valid at least this long.
        'licence_min_days_left' => 30,
    ],

    // KYC files. "local" = storage/app/private of this machine; "media" = the private bucket (config/filesystems.php).
    'documents' => [
        'disk' => env('VENDOR_DOCUMENTS_DISK', 'local'),
        // How long links to upload and to view a file work.
        'link_minutes' => 5,
    ],
];
