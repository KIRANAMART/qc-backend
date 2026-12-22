<?php

declare(strict_types=1);

/*
 * The browser never calls our API directly (each web app has its own proxy), so no API path is open to other
 * origins. Only on a developer's machine the vendor portal sends KYC files straight to this server, with a
 * signed link, as it does to the bucket elsewhere (KAN-316, disk "local").
 */
return [
    'paths' => env('APP_ENV') === 'local' ? ['storage/*'] : [],
    'allowed_methods' => ['PUT'],
    'allowed_origins' => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Content-Type'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
