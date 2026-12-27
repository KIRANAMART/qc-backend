<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Coupons;

final class CouponCode
{
    /** " save 50 " => "SAVE50". Customers may type small letters and spaces. */
    public static function clean(string $typed): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/u', '', $typed));
    }

    public static function isValid(string $code): bool
    {
        return preg_match('/\A[A-Z0-9]{4,15}\z/', $code) === 1;
    }
}
