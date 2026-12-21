<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

/** Store phone and email for staff who don't run the store (STR-W2). */
final class MaskedContact
{
    /** "+919800000001" -> "+91 98••• ••001". */
    public static function phone(string $phone): string
    {
        return '+91 '.substr($phone, 3, 2).'••• ••'.substr($phone, -3);
    }

    /** "blr01@kiranamart.in" -> "b••••@kiranamart.in". */
    public static function email(?string $email): ?string
    {
        return $email === null ? null : mb_substr($email, 0, 1).'••••'.strstr($email, '@');
    }
}
