<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use Illuminate\Support\Facades\DB;

/** Splits typed text into size, words and their other meanings. */
final class ReadSearch
{
    /** Long texts bring nothing: all words must fit anyway. */
    private const MAX_WORDS = 10;

    /** While typing, a word of the list is recognised from here: "alo" can become aloo. */
    private const MIN_STARTED = 3;

    /** @param  bool  $typing  the last word may not be complete */
    public function __invoke(string $text, bool $typing = false): SearchTerms
    {
        [$size, $rest] = SearchSize::takeFrom($text);
        $words = array_slice(SearchText::words($rest), 0, self::MAX_WORDS);
        $list = $this->list();

        $parts = [];
        for ($i = 0; $i < count($words); $i += $length) {
            // The longest entry wins: "shimla mirch" before "mirch".
            for ($length = min(3, count($words) - $i); $length > 1 && ! isset($list[implode(' ', array_slice($words, $i, $length))]); $length--);
            $typed = implode(' ', array_slice($words, $i, $length));
            $meanings = $list[$typed] ?? [];
            if ($meanings === [] && $typing && $i + $length === count($words) && mb_strlen($typed) >= self::MIN_STARTED) {
                $meanings = $this->started($list, $typed);
            }
            $parts[] = new SearchPart($typed, $meanings);
        }

        return new SearchTerms($parts, $size, $typing);
    }

    /**
     * The meanings of the shortest entry that starts like this.
     *
     * @param  array<string, list<SearchMeaning>>  $list
     * @return list<SearchMeaning>
     */
    private function started(array $list, string $typed): array
    {
        $words = array_filter(array_map(strval(...), array_keys($list)), fn (string $word): bool => str_starts_with($word, $typed));
        usort($words, fn (string $a, string $b): int => [strlen($a), $a] <=> [strlen($b), $b]);

        return $words === [] ? [] : $list[$words[0]];
    }

    /** @return array<string, list<SearchMeaning>> about 150 rows, so all of them at once */
    private function list(): array
    {
        $list = [];
        foreach (DB::table('catalog.search_synonyms')->orderBy('id')->get(['word', 'means', 'except']) as $row) {
            $list[$row->word][] = new SearchMeaning($row->word, $row->means, $row->except);
        }

        return $list;
    }
}
