<?php

declare(strict_types=1);

return [
    'adjustments' => [
        // Worth more than this at buying cost, somebody else has to approve it. Not confirmed yet (KAN-496).
        'approval_above_paise' => (int) env('INVENTORY_APPROVAL_ABOVE_PAISE', 200_000),
        'max_pieces' => 9999,
        // "Damaged goods of this store in the last 30 days", for the person who approves.
        'pattern_days' => 30,
    ],

    'levels' => [
        'max' => 9999,
        // Saved together.
        'max_at_once' => 100,
    ],

    'counts' => [
        // Counting or waiting for a review, in one store.
        'max_open' => 5,
        'max_chosen_products' => 200,
        'max_pieces' => 9999,
        // Only for "about 20 minutes" before a count starts.
        'seconds_per_product' => 30,
        // Marked in the list when nobody typed anything for so long. It stays open.
        'quiet_hours' => 48,
        // "Large difference" in the review, one of the two is enough.
        'large_percent' => 50,
        'large_paise' => 50_000,
    ],

    'movements' => [
        // First choice and longest time, for all products of a store and for one product.
        'days' => 7,
        'max_days' => 90,
        'product_days' => 30,
        'product_max_days' => 366,
    ],

    // Suppliers, purchase orders and goods receipts (docs/purchasing.md). None of the numbers is confirmed yet (KAN-497).
    'suppliers' => [
        'payment_days' => [0, 7, 15, 30, 45],
        'max_lead_days' => 30,
        // "Licence ends soon"
        'licence_soon_days' => 30,
        // Bought, delivered and late deliveries on the page of a supplier.
        'numbers_days' => 90,
    ],

    'purchase_orders' => [
        // With GST. Above it, somebody with the permission to approve has to send it.
        'approval_above_paise' => (int) env('INVENTORY_PO_APPROVAL_ABOVE_PAISE', 2_500_000),
        'max_lines' => 200,
        'max_pieces' => 9999,
        'max_days_ahead' => 60,
        'max_days' => 90,
        // "Price is unusual" next to the last one.
        'unusual_price_percent' => 10,
    ],

    'receipts' => [
        // More than ordered may be kept up to this part of the order, rounded up.
        'extra_percent' => 10,
        // A best before date may be this much later than today plus the shelf life.
        'date_slack_days' => 31,
        // For goods whose shelf life the catalog does not know.
        'max_days_ahead' => 3650,
        'max_batches_per_line' => 10,
        'max_days' => 90,
    ],

    'batches' => [
        // The last day to sell is this part of the shelf life before the best before date, at most so many days.
        'shelf_life_percent' => 30,
        'max_days_before_expiry' => 45,
        // "Ends soon", first choice of the screen.
        'soon_days' => 7,
    ],

    // What vendors type for their own locations (docs/vendor-stock.md). Not confirmed yet (KAN-498).
    'vendor_stock' => [
        // Of one product at one location.
        'max_pieces' => 99_999,
        // More than this on top of the old number: "is this right?"
        'large_increase' => 500,
        // Saved together.
        'max_at_once' => 100,
        'max_level' => 9999,
        // New goods can be taken back with one button for so long.
        'undo_minutes' => 15,
        'files' => [
            // Must be the disk of the catalog files; api and worker must see the same files.
            'disk' => env('CATALOG_MEDIA_DISK', 'local'),
            'max_rows' => 5000,
            'max_bytes' => 10 * 1024 * 1024,
            // Shelves change fast, so a check is not good for long.
            'check_hours' => 1,
            // One run of the job works so long and then lets others go first.
            'work_seconds' => 40,
            'link_minutes' => 5,
            'keep_file_days' => 30,
            'keep_list_days' => 90,
        ],
    ],

    // What customers see and can order (docs/availability.md). None of the numbers is confirmed yet (KAN-499).
    'shop' => [
        // "Only 5 left" from here down. Above it customers get no number.
        'few_from' => 5,
        // Of one pack size from one seller, for all products. The bill has the same limit (config/pricing.php).
        'max_per_order' => (int) env('SHOP_MAX_PER_ORDER', 10),
        // For one question.
        'max_sizes' => 100,
    ],

    'orders' => [
        // So long the pieces are kept while the customer pays. Doc 08 says 10.
        'hold_minutes' => (int) env('INVENTORY_HOLD_MINUTES', 15),
    ],

    // "Notify me" when a product is back.
    'alerts' => [
        'max_open' => 30,
        'days' => 30,
        // After a restock we look again before anybody gets a message, so a typing mistake sends nothing.
        'wait_minutes' => 10,
        // In India.
        'from_hour' => 9,
        'until_hour' => 21,
        // Finished ones, in the list of the customer.
        'keep_days' => 7,
    ],

    // On the purchase order. Empty until the company is registered.
    'company' => [
        'legal_name' => env('COMPANY_LEGAL_NAME') ?: env('APP_NAME', 'KiranaMart'),
        'gstin' => env('COMPANY_GSTIN') ?: null,
    ],
];
