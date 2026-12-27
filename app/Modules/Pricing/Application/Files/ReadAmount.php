<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

final class ReadAmount
{
    /** "39.50" or "₹39.5" => 3950. Null for an empty cell. */
    public static function from(string $column, string $cell): ?int
    {
        $amount = str_replace(['₹', ' '], '', $cell);
        if ($amount === '') {
            return null;
        }
        if (preg_match('/\A(\d{1,7})(?:\.(\d{1,2}))?\z/', $amount, $match) === 1) {
            $paise = (int) $match[1] * 100 + (int) str_pad($match[2] ?? '0', 2, '0');
            if ($paise > 0 && $paise <= 100_000_000) {
                return $paise;
            }
        }
        throw new CellProblem($column, preg_match('/\A\d+,\d{1,2}\z/', $amount) === 1 ? 'Write a point, like '.str_replace(',', '.', $amount) : 'Write an amount above 0 without other signs, like 1245.00');
    }
}
