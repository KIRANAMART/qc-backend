<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

/** GST number of a company: state code, PAN, running number, Z and a check digit. */
final class Gstin
{
    private const CHARACTERS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public static function isValid(string $gstin): bool
    {
        return preg_match('/\A\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]\z/', $gstin) === 1 && self::checkDigit($gstin) === $gstin[14];
    }

    /** First two digits: 29 = Karnataka. */
    public static function stateCode(string $gstin): string
    {
        return substr($gstin, 0, 2);
    }

    private static function checkDigit(string $gstin): string
    {
        $sum = 0;
        foreach (str_split(substr($gstin, 0, 14)) as $i => $character) {
            $product = (int) strpos(self::CHARACTERS, $character) * ($i % 2 + 1);
            $sum += intdiv($product, 36) + $product % 36;
        }

        return self::CHARACTERS[(36 - $sum % 36) % 36];
    }
}
