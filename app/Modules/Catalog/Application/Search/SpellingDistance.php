<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** How many wrong, missing, extra or swapped letters are between two words. */
final class SpellingDistance
{
    public static function between(string $a, string $b): int
    {
        [$a, $b] = [mb_str_split($a), mb_str_split($b)];
        $rows = [range(0, count($b))];
        foreach ($a as $i => $letter) {
            $rows[$i + 1] = [$i + 1];
            foreach ($b as $j => $other) {
                $rows[$i + 1][$j + 1] = min($rows[$i][$j + 1] + 1, $rows[$i + 1][$j] + 1, $rows[$i][$j] + ($letter === $other ? 0 : 1));
                if ($i > 0 && $j > 0 && $letter === $b[$j - 1] && $a[$i - 1] === $other) {
                    $rows[$i + 1][$j + 1] = min($rows[$i + 1][$j + 1], $rows[$i - 1][$j - 1] + 1);
                }
            }
        }

        return $rows[count($a)][count($b)];
    }

    /** The same for a word that is still being typed: "tomot" is one letter away from the start of tomato. */
    public static function toStart(string $typed, string $word): int
    {
        $length = mb_strlen($typed);

        return min(array_map(fn (int $cut): int => self::between($typed, mb_substr($word, 0, $cut)), [max(1, $length - 1), $length, $length + 1]));
    }
}
