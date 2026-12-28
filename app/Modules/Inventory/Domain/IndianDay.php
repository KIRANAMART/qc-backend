<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

use Carbon\CarbonImmutable;

/** Dates of goods and orders are days in India, written Y-m-d, so they compare like words. */
final class IndianDay
{
    public static function today(): string
    {
        return self::in(0);
    }

    /** Below 0 = days ago. */
    public static function in(int $days): string
    {
        return CarbonImmutable::now('Asia/Kolkata')->addDays($days)->format('Y-m-d');
    }
}
