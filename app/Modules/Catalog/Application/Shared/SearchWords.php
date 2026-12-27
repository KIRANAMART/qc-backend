<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shared;

use Illuminate\Contracts\Database\Query\Builder;

/** Every word somebody typed must be somewhere in a lower case text. The order does not matter. */
final class SearchWords
{
    private const MAX = 8;

    /** @param  string  $sql  a column or expression, never input of a user */
    public static function apply(Builder $query, string $sql, string $search): void
    {
        $words = preg_split('/\s+/u', mb_strtolower(trim($search)), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        foreach (array_slice($words, 0, self::MAX) as $word) {
            $query->whereRaw("{$sql} like ?", ['%'.addcslashes($word, '%_\\').'%']);
        }
    }
}
