<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

/** "10% off" */
final class Discount
{
    /** Rounded down, so we never promise more. 0 without an MRP, e.g. for loose items. */
    public static function percent(int $pricePaise, ?int $mrpPaise): int
    {
        return $mrpPaise === null || $mrpPaise <= $pricePaise ? 0 : intdiv(($mrpPaise - $pricePaise) * 100, $mrpPaise);
    }
}
