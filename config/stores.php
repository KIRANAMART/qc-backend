<?php

declare(strict_types=1);

/*
 * Stores module. Rules: docs/stores.md
 */
return [
    // Delivery promise shown to customers for our own dark stores (decision D6: 15 minutes).
    'delivery_minutes' => (int) env('STORES_DELIVERY_MINUTES', 15),

    // Code of the store whose products and prices are shown to visitors without a location and to search engines
    // (KAN-372), e.g. BLR-01. Empty = the oldest open store.
    'main_store' => (string) env('STORES_MAIN_STORE', ''),
];
