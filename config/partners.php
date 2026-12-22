<?php

declare(strict_types=1);

/*
 * Partners module (vendors). Rules: docs/vendor-applications.md
 */
return [
    // Status page of a vendor application on the vendor portal, linked in SMS and email.
    'application_url' => env('VENDOR_APPLICATION_URL', 'http://localhost:3300/application'),
];
