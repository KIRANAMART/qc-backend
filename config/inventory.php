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
];
