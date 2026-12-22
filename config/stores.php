<?php

declare(strict_types=1);

/*
 * Stores module. Rules: docs/stores.md
 */
return [
    // Delivery promise shown to customers for our own dark stores (decision D6: 15 minutes).
    'delivery_minutes' => (int) env('STORES_DELIVERY_MINUTES', 15),
];
