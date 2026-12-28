<?php

declare(strict_types=1);

/*
 * Catalog module. Rules: docs/catalog.md
 */
return [
    // GST rates a tax class can have, in percent. A new government rate is added here, no code change needed.
    'gst_rates' => array_map(floatval(...), explode(',', (string) env('CATALOG_GST_RATES', '0,5,18,40'))),

    // The customer category tree is cleared on every change. This is only the limit if clearing ever fails.
    'category_cache_seconds' => (int) env('CATALOG_CATEGORY_CACHE_SECONDS', 600),

    // Customer pages (KAN-372).
    'shop' => [
        // How long the list of what is sold at a place is kept. Stock in lists is at most this old; a new
        // price clears the list, and the cards themselves are read fresh.
        'range_seconds' => (int) env('CATALOG_RANGE_SECONDS', 60),
    ],

    // Attributes made by staff, next to the five built in ones.
    'max_own_attributes' => 30,

    // Pictures (KAN-405): uploads, originals and the shop sizes.
    'media' => [
        // local = storage/app/private on this machine; media = the bucket (MEDIA_* in .env). The API and the queue
        // worker must see the same files.
        'disk' => env('CATALOG_MEDIA_DISK', 'local'),
        // Address of the CDN in front of the bucket (KAN-381), without a slash at the end. It must serve only the
        // folder catalog/images; originals stay private. Empty = signed links that end.
        'public_url' => (string) env('CATALOG_MEDIA_URL', ''),
        // Upload links and links to originals.
        'link_minutes' => 5,
        // Signed links to the shop sizes, only without public_url.
        'view_link_minutes' => 60,
        // Memory the resize job may use: 25 megapixels open twice.
        'memory_mb' => 320,
    ],

    // What a vendor may have (KAN-371).
    'vendors' => [
        'max_listings' => 5000,
        'max_waiting_requests' => 50,
        // Photos uploaded for a product request that was never sent.
        'keep_photo_days' => 7,
    ],

    // Import and export of products as CSV (KAN-407), on the disk of the pictures.
    'files' => [
        'max_import_rows' => 5000,
        'max_import_bytes' => 10 * 1024 * 1024,
        'max_export_rows' => 50_000,
        // A check older than this must be done again before the import starts.
        'check_hours' => 24,
        // A job works this long, then goes to the back of the queue. Keep it well below the timeout of RunFileJob.
        'work_seconds' => 40,
        // Files and rows, then the jobs themselves.
        'keep_file_days' => 30,
        'keep_job_days' => 90,
        // The page in the admin web, for the email when a job is done.
        'page_url' => env('CATALOG_FILES_URL', 'http://localhost:3000/dashboard/catalog/import'),
    ],
];
