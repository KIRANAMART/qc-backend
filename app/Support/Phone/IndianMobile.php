<?php

declare(strict_types=1);

namespace App\Support\Phone;

/** Indian mobile numbers, stored as +91XXXXXXXXXX (staff, customers, vendors and stores). */
final class IndianMobile
{
    /** "98765 43210", "+91-9876543210", "919876543210" -> "+919876543210"; anything else -> null. */
    public static function normalise(string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }

        return preg_match('/\A[6-9]\d{9}\z/', $digits) === 1 ? '+91'.$digits : null;
    }
}
