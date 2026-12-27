<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Copies the word list of config/catalog-search.php into the table. The list is the only source: what is not in it goes away. */
final class LoadSynonyms
{
    /** @param  array<string, string|list<string>>  $list */
    public function __construct(private readonly array $list) {}

    /** @return int number of meanings */
    public function __invoke(): int
    {
        $rows = [];
        foreach ($this->list as $word => $meanings) {
            foreach ((array) $meanings as $meaning) {
                [$means, $except] = [...explode('|not ', $meaning), null];
                $row = ['word' => SearchText::plain((string) $word), 'means' => SearchText::plain($means), 'except' => $except === null ? null : SearchText::plain($except)];
                $rows["{$row['word']}|{$row['means']}"] = ['id' => strtolower((string) Str::ulid()), ...$row];
            }
        }

        DB::transaction(function () use ($rows): void {
            DB::table('catalog.search_synonyms')->delete();
            DB::table('catalog.search_synonyms')->insert(array_values($rows));
        });

        return count($rows);
    }
}
