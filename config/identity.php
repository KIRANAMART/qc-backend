<?php

declare(strict_types=1);

/*
 * Identity module (IAM). Staff login and sessions: KAN-158, defaults from wireframe IAM-W1 (KAN-152).
 */
return [

    'staff' => [
        // Opaque bearer tokens, stored only as SHA-256 hashes.
        'access_token_minutes' => (int) env('STAFF_ACCESS_TOKEN_MINUTES', 15),
        'refresh_token_days' => (int) env('STAFF_REFRESH_TOKEN_DAYS', 7),

        // "Remember me" keeps the session up to 30 days; without it the session ends after 8 hours idle.
        'remember_session_days' => (int) env('STAFF_REMEMBER_SESSION_DAYS', 30),
        'session_days' => (int) env('STAFF_SESSION_DAYS', 7),
        'idle_timeout_minutes' => (int) env('STAFF_IDLE_TIMEOUT_MINUTES', 480),

        // Lockout: this many wrong passwords in a row lock the account for lockout_minutes.
        'max_failed_logins' => (int) env('STAFF_MAX_FAILED_LOGINS', 5),
        'lockout_minutes' => (int) env('STAFF_LOCKOUT_MINUTES', 15),

        // Password reset link: single use, valid this long. Sent to the admin web.
        'password_reset_minutes' => (int) env('STAFF_PASSWORD_RESET_MINUTES', 30),
        'password_reset_url' => env('STAFF_PASSWORD_RESET_URL', 'http://localhost:3000/reset-password'),

        // Invite (KAN-159): a new staff user gets a set-password link valid this long; admins never set passwords.
        'invite_hours' => (int) env('STAFF_INVITE_HOURS', 48),
        'invite_url' => env('STAFF_INVITE_URL', 'http://localhost:3000/set-password'),

        // A new password may not be one of the last N passwords (current one included).
        'password_history' => 3,
    ],

    /*
     * Audit log (KAN-161/173, IAM-W4 defaults): entries stay online (list + drawer) for retention_days, then
     * identity:archive-audit (daily, 02:30 IST) moves them as gzip JSON lines to archive_disk and removes them
     * from the table. Keep archives 7 years (bucket lifecycle). Less than 90 days is refused (the list allows
     * 90-day queries).
     */
    'audit' => [
        'retention_days' => (int) env('AUDIT_RETENTION_DAYS', 365),
        'archive_disk' => env('AUDIT_ARCHIVE_DISK', 'local'),
        'archive_path' => env('AUDIT_ARCHIVE_PATH', 'audit-archive'),
        'archive_batch' => 1000,
    ],

    /*
     * Customers (customer web + app), KAN-162. Defaults from wireframe IAM-W5 (KAN-156).
     * The verified mobile number is the identity key; email and Google are linked to the same account.
     */
    'customer' => [
        // Opaque bearer tokens (SHA-256 hashes only). The session is rolling: each refresh extends it.
        'access_token_minutes' => (int) env('CUSTOMER_ACCESS_TOKEN_MINUTES', 15),
        'session_days' => (int) env('CUSTOMER_SESSION_DAYS', 30),

        // OTP: 6 digits, valid 5 minutes, resend after 30 s, at most 3 resends per 15 minutes,
        // 5 wrong codes lock the number for 15 minutes. Sends per hour: config/api.php auth.otp limiter.
        'otp_length' => 6,
        'otp_minutes' => (int) env('CUSTOMER_OTP_MINUTES', 5),
        'otp_resend_seconds' => (int) env('CUSTOMER_OTP_RESEND_SECONDS', 30),
        'otp_max_resends' => (int) env('CUSTOMER_OTP_MAX_RESENDS', 3),
        'otp_resend_window_minutes' => 15,
        'otp_max_attempts' => (int) env('CUSTOMER_OTP_MAX_ATTEMPTS', 5),
        'otp_lockout_minutes' => (int) env('CUSTOMER_OTP_LOCKOUT_MINUTES', 15),

        // Email + password: 5 wrong passwords lock the account for 15 minutes.
        'max_failed_logins' => (int) env('CUSTOMER_MAX_FAILED_LOGINS', 5),
        'lockout_minutes' => (int) env('CUSTOMER_LOCKOUT_MINUTES', 15),

        // Links sent by email (single use): verify email before the first email login, reset password.
        'email_verify_hours' => (int) env('CUSTOMER_EMAIL_VERIFY_HOURS', 24),
        'email_verify_url' => env('CUSTOMER_EMAIL_VERIFY_URL', 'http://localhost:3000/verify-email'),
        'password_reset_minutes' => (int) env('CUSTOMER_PASSWORD_RESET_MINUTES', 30),
        'password_reset_url' => env('CUSTOMER_PASSWORD_RESET_URL', 'http://localhost:3000/reset-password'),

        // Google sign-in for an unknown Google account: the app verifies a mobile number (OTP) within this time.
        'google_link_minutes' => 15,
        // Google ID token check: "none" (sign-in off, 503) or "google" (KAN-174: Google's keys, our client ids).
        'google_driver' => env('CUSTOMER_GOOGLE_DRIVER', 'none'),
        // OAuth web client id(s) from Google Cloud, comma separated (web now, Android/iOS later). Public values.
        'google_client_ids' => array_values(array_filter(array_map('trim', explode(',', (string) env('CUSTOMER_GOOGLE_CLIENT_IDS', ''))))),
        'google_certs_url' => env('CUSTOMER_GOOGLE_CERTS_URL', 'https://www.googleapis.com/oauth2/v3/certs'),
    ],

    /*
     * Vendor portal users (KAN-163). Defaults from wireframe IAM-W6 (KAN-157): same session, lockout and
     * password rules as staff; the mobile number is the login id; links go by SMS (and email if set).
     */
    'vendor' => [
        'access_token_minutes' => (int) env('VENDOR_ACCESS_TOKEN_MINUTES', 15),
        'refresh_token_days' => (int) env('VENDOR_REFRESH_TOKEN_DAYS', 7),
        'remember_session_days' => (int) env('VENDOR_REMEMBER_SESSION_DAYS', 30),
        'session_days' => (int) env('VENDOR_SESSION_DAYS', 7),
        'idle_timeout_minutes' => (int) env('VENDOR_IDLE_TIMEOUT_MINUTES', 480),

        'max_failed_logins' => (int) env('VENDOR_MAX_FAILED_LOGINS', 5),
        'lockout_minutes' => (int) env('VENDOR_LOCKOUT_MINUTES', 15),

        // Links to the vendor portal: reset (30 min) and invite/set password (48 h), single use.
        'password_reset_minutes' => (int) env('VENDOR_PASSWORD_RESET_MINUTES', 30),
        'password_reset_url' => env('VENDOR_PASSWORD_RESET_URL', 'http://localhost:3300/reset-password'),
        'invite_hours' => (int) env('VENDOR_INVITE_HOURS', 48),
        'invite_url' => env('VENDOR_INVITE_URL', 'http://localhost:3300/set-password'),

        'password_history' => 3,

        // Invited + active users per vendor, owner included.
        'max_active_staff' => (int) env('VENDOR_MAX_ACTIVE_STAFF', 20),
    ],

];
