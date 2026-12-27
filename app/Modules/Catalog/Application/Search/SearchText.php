<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use Normalizer;

/** Writes product names and typed words the same way: small letters, no accents or signs, "500ml" = "500 ml". */
final class SearchText
{
    /** Words with one space in between. They hold only letters and digits, so they are safe inside a tsquery. */
    public static function plain(string $text): string
    {
        $text = Normalizer::normalize(mb_scrub($text), Normalizer::FORM_KD) ?: '';
        // Accents, and the ' of "Lay's".
        $text = (string) preg_replace('/\p{M}+|[\'’`]/u', '', mb_strtolower($text));
        $text = (string) preg_replace('/(?<=\d)(?=\p{L})|(?<=\p{L})(?=\d)|[^\p{L}\d]+/u', ' ', $text);

        return trim((string) preg_replace('/ {2,}/', ' ', $text));
    }

    /** @return list<string> */
    public static function words(string $text): array
    {
        $plain = self::plain($text);

        return $plain === '' ? [] : explode(' ', $plain);
    }
}
