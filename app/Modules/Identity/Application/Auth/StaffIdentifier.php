<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Auth;

use App\Modules\Identity\Domain\Models\StaffUser;
use App\Support\Phone\IndianMobile;

/**
 * Staff sign in with an email address or an Indian mobile number (IAM-W1).
 * Mobile numbers are stored as +91XXXXXXXXXX.
 */
final class StaffIdentifier
{
    public static function normalisePhone(string $value): ?string
    {
        return IndianMobile::normalise($value);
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
