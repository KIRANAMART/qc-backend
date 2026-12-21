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

];
