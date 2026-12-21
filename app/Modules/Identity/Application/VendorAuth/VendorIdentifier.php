<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Application\Auth\IndianMobile;
use App\Modules\Identity\Domain\Models\VendorUser;

/** Vendor users sign in with their mobile number (login id) or, if they added one, their email (IAM-W6). */
final class VendorIdentifier
{
    public static function findUser(string $identifier): ?VendorUser
    {
        $identifier = trim($identifier);

        if (str_contains($identifier, '@')) {
            return VendorUser::query()->where('email', mb_strtolower($identifier))->first();
        }

        $phone = IndianMobile::normalise($identifier);

        return $phone === null ? null : VendorUser::query()->where('phone', $phone)->first();
    }
}
