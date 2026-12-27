<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain;

/** The number under a barcode: EAN-8, UPC-A, EAN-13 or GTIN-14. The last digit is made from the others. */
final class Barcode
{
    public static function isValid(string $code): bool
    {
        if (preg_match('/\A(?:\d{8}|\d{12,14})\z/', $code) !== 1) {
            return false;
        }

        $sum = 0;
        foreach (str_split(strrev($code)) as $place => $digit) {
            // Places 1, 3, 5, ... count three times, seen from the right. Place 0 is the check digit itself.
            $sum += (int) $digit * ($place % 2 === 1 ? 3 : 1);
        }

        return $sum % 10 === 0;
    }
}
