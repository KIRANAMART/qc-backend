<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

/** Money of a line of a purchase order, in whole paise. GST is rounded once per line, half up. */
final class LineAmount
{
    public static function gst(int $goodsPaise, int $gstBps): int
    {
        return intdiv($goodsPaise * $gstBps + 5000, 10000);
    }

    /** What one piece costs us with GST. */
    public static function withGst(int $pricePaise, int $gstBps): int
    {
        return $pricePaise + self::gst($pricePaise, $gstBps);
    }

    /** From a buying cost with GST back to a price without it. */
    public static function withoutGst(int $costPaise, int $gstBps): int
    {
        return max(1, intdiv($costPaise * 20000 + 10000 + $gstBps, 2 * (10000 + $gstBps)));
    }
}
