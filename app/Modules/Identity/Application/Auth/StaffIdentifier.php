<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Auth;

use App\Modules\Identity\Domain\Models\StaffUser;

/**
 * Staff sign in with an email address or an Indian mobile number (IAM-W1).
 * Mobile numbers are stored as +91XXXXXXXXXX.
 */
final class StaffIdentifier
{
    public static function normalisePhone(string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }

        return preg_match('/\A[6-9]\d{9}\z/', $digits) === 1 ? '+91'.$digits : null;
    }

    public static function findUser(string $identifier): ?StaffUser
    {
        $identifier = trim($identifier);

        if (str_contains($identifier, '@')) {
            return StaffUser::query()->where('email', mb_strtolower($identifier))->first();
        }

        $phone = self::normalisePhone($identifier);

        return $phone === null ? null : StaffUser::query()->where('phone', $phone)->first();
    }
}
