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
];
