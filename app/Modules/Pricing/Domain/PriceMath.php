<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain;

use App\Modules\Pricing\Domain\Enums\Rounding;
use App\Modules\Pricing\Domain\Enums\RuleMethod;

/** The arithmetic of prices, in whole paise only. */
final class PriceMath
{
    /** Hundredths of a percent in 100% */
    private const WHOLE = 10_000;

    /** What a rule gives before the limits of MRP and brand. Percent is rounded in favour of the customer. */
    public static function byRule(RuleMethod $method, int $percentBps, Rounding $rounding, ?int $costPaise, int $mrpPaise): int
    {
        if ($method === RuleMethod::Markup && $costPaise === null) {
            return $mrpPaise;
        }
        $price = $method === RuleMethod::Markup
            ? intdiv($costPaise * (self::WHOLE + $percentBps), self::WHOLE)
            : intdiv($mrpPaise * (self::WHOLE - $percentBps), self::WHOLE);

        return $rounding->apply($price);
    }

    /** The lowest price with this discount: 20% of ₹38.00 => ₹30.40 */
    public static function lowest(int $mrpPaise, ?int $maxDiscountPercent): int
    {
        return $maxDiscountPercent === null ? 1 : max(1, intdiv($mrpPaise * (100 - $maxDiscountPercent) + 99, 100));
    }

    /** For "x% off": rounded down, so we never promise too much. */
    public static function percentOff(int $pricePaise, int $mrpPaise): int
    {
        return intdiv(max(0, $mrpPaise - $pricePaise) * 100, $mrpPaise);
    }

    /** More than half up or down: mostly a digit too much or too few. */
    public static function isUnusual(?int $oldPaise, int $newPaise): bool
    {
        return $oldPaise !== null && abs($newPaise - $oldPaise) * 2 > $oldPaise;
    }
}
