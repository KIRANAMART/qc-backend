<?php

declare(strict_types=1);

namespace App\Support\Phone;

/** Indian phone numbers that may be a landline (shop contact), stored as +91XXXXXXXXXX. Logins use IndianMobile. */
final class IndianPhone
{
    /** "080 4000 0012", "+91 80 4000 0012", "98765 43210" -> "+91" and 10 digits; anything else -> null. */
    public static function normalise(string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return preg_match('/\A[1-9]\d{9}\z/', $digits) === 1 ? '+91'.$digits : null;
    }
}
