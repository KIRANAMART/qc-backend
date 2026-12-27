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
];
