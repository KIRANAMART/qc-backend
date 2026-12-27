<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

/** How much two product names look alike, from 0 to 1. Case, order of words and small typing mistakes matter little. */
final class NameLikeness
{
    /** @param  string|null  $brand  left out of both names: "Amul Taaza" of Amul is "Taaza" */
    public static function between(string $one, string $other, ?string $brand = null): float
    {
        $without = $brand === null ? [] : self::words($brand);
        $a = self::words($one, $without);
        $b = self::words($other, $without);

        $shared = count(array_intersect($a, $b));
        similar_text(implode(' ', $a), implode(' ', $b), $percent);

        // Letters alone make "toned milk" and "gold milk" look alike, so they count only when nearly all are the same.
        return max(2 * $shared / max(1, count($a) + count($b)), $percent >= 85 ? $percent / 100 : 0);
    }

    /**
     * @param  list<string>  $without
     * @return list<string>
     */
    private static function words(string $name, array $without = []): array
    {
        $words = array_values(array_unique(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($name), flags: PREG_SPLIT_NO_EMPTY) ?: []));
        $left = array_values(array_diff($words, $without));

        return $left === [] ? $words : $left;
    }
}
