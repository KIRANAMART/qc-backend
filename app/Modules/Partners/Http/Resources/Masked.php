<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

/** Private details for staff who may look at an application but not decide it. */
final class Masked
{
    /** "29ABCDE1234F1Z5" -> "•••••••••••F1Z5". */
    public static function number(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $visible = min(4, intdiv(mb_strlen($value), 2));

        return str_repeat('•', mb_strlen($value) - $visible).mb_substr($value, mb_strlen($value) - $visible);
    }

    /** "+919800000101" -> "+91 98••• ••101". */
    public static function phone(string $phone): string
    {
        return '+91 '.substr($phone, 3, 2).'••• ••'.substr($phone, -3);
    }

    /** "lr@example.com" -> "l••••@example.com". */
    public static function email(?string $email): ?string
    {
        return $email === null ? null : mb_substr($email, 0, 1).'••••'.strstr($email, '@');
    }

    /** "Lakshmi Rao" -> "L•••••• R••". */
    public static function name(?string $name): ?string
    {
        return $name === null ? null : (string) preg_replace('/(?<=[\p{L}\p{N}])[^\s]/u', '•', $name);
    }
}
