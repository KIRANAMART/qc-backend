<?php

declare(strict_types=1);

return [
    // Up to this many prices (stores x pack sizes) change while staff wait; more of them in the background.
    'prices_at_once' => 500,
    // After a change of the catalog, up to this many pack sizes at once, in all stores: more than any product has.
    'pack_sizes_at_once' => 100,
    // A background job works this long, then goes to the back of the queue. Keep it well below the timeout of the job.
    'work_seconds' => 40,

    // Change many prices with a CSV file (KAN-472).
    'files' => [
        // Must be the disk of the catalog files; api and worker must see the same files.
        'disk' => env('CATALOG_MEDIA_DISK', 'local'),
        'max_rows' => 5000,
        'max_bytes' => 10 * 1024 * 1024,
        // One line with a city code changes every store of the city.
        'max_prices' => 25_000,
        'check_hours' => 24,
        'link_minutes' => 5,
        'keep_file_days' => 30,
        'keep_list_days' => 90,
        // The page in the admin web, for the email when a file is done.
        'page_url' => env('PRICING_FILES_URL', 'http://localhost:3000/dashboard/pricing/price-lists/import'),
    ],

    'history' => [
        // Days that one question may cover, unless it is about one product in one store.
        'max_days' => 90,
    ],
];
