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
        'page_url' => env('PRICING_FILES_URL', 'http://localhost:3000/dashboard/pricing/import'),
    ],

    // Fees, commission and cash on delivery (KAN-442). The amounts are in the database; staff change them.
    'settings' => [
        // Not confirmed by a CA yet. The GST is inside the fees and comes on top of the commission.
        'fees_gst_percent' => (int) env('PRICING_FEES_GST_PERCENT', 18),
        'commission_gst_percent' => (int) env('PRICING_COMMISSION_GST_PERCENT', 18),
        // A change clears the cache at once. This is only the longest time an old value lasts if that fails.
        'cache_seconds' => 60,
    ],

    // Coupons (KAN-443). What a coupon gives and who can use it is in the database; staff change it.
    'coupons' => [
        // Codes we don't know, per customer or IP address of a guest, before the check stops for a while.
        'wrong_codes' => 10,
        'wrong_codes_minutes' => 10,
        // In the list of the cart.
        'list_max' => 20,
        'report_days' => 30,
        'report_max_days' => 90,
    ],

    // The bill of a cart (KAN-444).
    'quotes' => [
        // Cache store for the bills of the checkout. All api pods must share it.
        'store' => env('PRICING_QUOTES_STORE', 'redis'),
        // So long the customer pays the prices they saw when the checkout started.
        'keep_minutes' => 10,
        // For one question, not a rule for the cart.
        'max_items' => 100,
        // The most of one pack size in one order, the same setting as in config/inventory.php.
        'max_quantity' => (int) env('SHOP_MAX_PER_ORDER', 10),
        'max_prices' => 100,
    ],

    'history' => [
        // Days that one question may cover, unless it is about one product in one store.
        'max_days' => 90,
    ],
];
