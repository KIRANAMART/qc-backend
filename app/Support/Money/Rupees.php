<?php

declare(strict_types=1);

namespace App\Support\Money;

/** Writes paise the way people read them. Amounts are always whole paise; this is only for texts. */
final class Rupees
{
    /** 124500 => "₹1,245.00" */
    public static function text(int $paise): string
    {
        return '₹'.number_format(intdiv($paise, 100)).'.'.self::cents($paise);
    }

    /** 124500 => "1245.00", for a cell of a CSV file */
    public static function plain(int $paise): string
    {
        return intdiv($paise, 100).'.'.self::cents($paise);
    }

    private static function cents(int $paise): string
    {
        return str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);
    }
}
