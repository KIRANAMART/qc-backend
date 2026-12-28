<?php

declare(strict_types=1);

/*
 * API conventions and limits (KAN-72). Rules: docs/api-conventions.md
 */
return [

    /*
     * First URL segment(s) each module may own inside an API group: /{app}/v1/{prefix}/...
     * A prefix belongs to exactly one module. "health" is reserved for the group health check.
     */
    'modules' => [
        'Identity' => ['auth', 'access', 'addresses'],
        'Catalog' => ['catalog'],
        'Inventory' => ['inventory'],
        'Stores' => ['stores'],
        'Pricing' => ['pricing'],
        'Cart' => ['cart', 'checkout'],
        'Orders' => ['orders'],
        'Payments' => ['payments', 'wallet'],
        'Delivery' => ['delivery'],
        'Partners' => ['partners'],
        'Notifications' => ['notifications'],
        'Support' => ['support'],
        'Reporting' => ['reports'],
    ],

    'reserved_prefixes' => ['health'],

    /*
     * Rate limits. Counters live in the cache store "cache.limiter" (Redis outside tests),
     * so every API pod shares them.
     */
    'rate_limits' => [
        // Requests per minute per signed-in user, or per IP for guests.
        'admin_per_minute' => (int) env('RATE_LIMIT_ADMIN_PER_MINUTE', 120),
        'customer_per_minute' => (int) env('RATE_LIMIT_CUSTOMER_PER_MINUTE', 60),
        'vendor_per_minute' => (int) env('RATE_LIMIT_VENDOR_PER_MINUTE', 120),

        // Login with password (staff, vendors): route middleware throttle:auth.login
        'login_per_ip_per_minute' => (int) env('RATE_LIMIT_LOGIN_PER_IP', 20),
        'login_per_identifier_per_minute' => (int) env('RATE_LIMIT_LOGIN_PER_IDENTIFIER', 5),

        // Forgot password (staff, vendors): route middleware throttle:auth.password
        'password_reset_per_identifier_per_hour' => (int) env('RATE_LIMIT_PASSWORD_RESET_PER_IDENTIFIER', 3),
        'password_reset_per_ip_per_hour' => (int) env('RATE_LIMIT_PASSWORD_RESET_PER_IP', 20),

        // OTP send (SMS/WhatsApp cost money): route middleware throttle:auth.otp
        'otp_per_phone_per_hour' => (int) env('RATE_LIMIT_OTP_PER_PHONE', 5),
        'otp_per_ip_per_hour' => (int) env('RATE_LIMIT_OTP_PER_IP', 20),

        // "Notify me when you deliver here": route middleware throttle:service-requests
        'service_requests_per_ip_per_hour' => (int) env('RATE_LIMIT_SERVICE_REQUESTS_PER_IP', 5),

        // Upload links of one vendor application: route middleware throttle:partners.uploads
        'vendor_uploads_per_hour' => (int) env('RATE_LIMIT_VENDOR_UPLOADS_PER_HOUR', 60),

        // Upload links for photos of product requests, per vendor user: route middleware throttle:catalog.request-photos
        'vendor_request_photos_per_hour' => (int) env('RATE_LIMIT_VENDOR_REQUEST_PHOTOS_PER_HOUR', 200),

        // "Notify me" when a product is back, on and off: throttle:inventory.stock-alerts
        'stock_alerts_per_minute' => (int) env('RATE_LIMIT_STOCK_ALERTS_PER_MINUTE', 20),

        // Search suggestions while typing, next to the limit of all other customer calls: throttle:catalog.suggestions
        'suggestions_per_minute' => (int) env('RATE_LIMIT_SUGGESTIONS_PER_MINUTE', 60),
    ],

    /*
     * Proxies whose X-Forwarded-For / -Proto / -Host we believe (KAN-170). Comma-separated IPs or
     * CIDRs, e.g. "10.42.0.0/16" (k3s pod network: Traefik, Kong and the admin web BFF all run there).
     * Empty = trust nobody, so $request->ip() is the direct peer. Needed so the login and reset
     * limits count the real client, not the Kong or admin web pod.
     */
    'trusted_proxies' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_PROXIES', '')),
    ))),

];
