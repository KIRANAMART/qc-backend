<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use Illuminate\Support\Facades\DB;

/** Finds the nearest known words for words that are nowhere in the catalog. Letters only: "7up" and "501" stay as they are. */
final class CorrectSpelling
{
    /** Low, because short words share few groups of three letters. The distance below decides. */
    private const MIN_SIMILARITY = 0.2;

    private const PER_WORD = 3;

    /** @param  bool  $typing  the last word may not be complete */
    public function __invoke(SearchTerms $terms, bool $typing = false): Correction
    {
        $wrong = $this->unknown($terms, $typing);
        $near = $wrong === [] ? [] : $this->near($wrong, $typing ? end($wrong) : null);

        $sure = $wrong !== [];
        $fixed = [];
        foreach ($terms->parts as $part) {
            if (! in_array($part->typed, $wrong, true)) {
                $fixed[] = $part->typed;

                continue;
            }
            $found = $near[$part->typed] ?? [];
            $sure = $sure && $found !== [] && $this->isSure($part->typed, $found);
            $fixed[] = array_key_first($found);
        }

        $texts = in_array(null, $fixed, true) || $wrong === [] ? [] : [(new SearchTerms(array_map(fn (int|string $word): SearchPart => new SearchPart((string) $word), $fixed), $terms->size))->text()];
        for ($i = 0; $i < self::PER_WORD; $i++) {
            foreach ($near as $found) {
                if (isset(array_keys($found)[$i])) {
                    $texts[] = (string) array_keys($found)[$i];
                }
            }
        }

        return new Correction($sure ? $texts[0] : null, array_values(array_unique($texts)));
    }

    /** @return list<string> */
    private function unknown(SearchTerms $terms, bool $typing): array
    {
        $words = [];
        foreach ($terms->parts as $part) {
            if ($part->meanings === [] && preg_match('/\A\p{L}{3,}\z/u', $part->typed) === 1) {
                $words[] = $part->typed;
            }
        }

        return array_values(array_filter(array_unique($words), function (string $word) use ($typing): bool {
            $query = SearchQueryText::for(new SearchTerms([new SearchPart($word)], unfinished: $typing), $typing)->query();

            return DB::table('catalog.product_search')->whereRaw('document @@ ?::tsquery', [$query])->doesntExist();
        }));
    }

    /**
     * @param  list<string>  $wrong
     * @param  string|null  $started  this one may not be complete
     * @return array<string, array<string, int>> wrong word => near word => distance, nearest first
     */
    private function near(array $wrong, ?string $started): array
    {
        $rows = DB::transaction(function () use ($wrong): array {
            DB::statement("select set_config('pg_trgm.similarity_threshold', ?, true)", [(string) self::MIN_SIMILARITY]);

            return DB::select(<<<'SQL'
                select typed.word as typed, known.word, count(*) as products
                from (select word, unnest(array[word, catalog.search_stems(word)]) as form from jsonb_array_elements_text(?::jsonb) as word) typed
                join catalog.search_words known on known.word operator(public.%) typed.form
                group by typed.word, known.word
                union all
                select typed.word, list.word, 0
                from jsonb_array_elements_text(?::jsonb) as typed(word)
                join (select distinct word from catalog.search_synonyms) list on list.word operator(public.%) typed.word
                SQL, [json_encode($wrong, JSON_THROW_ON_ERROR), json_encode($wrong, JSON_THROW_ON_ERROR)]);
        });

        $found = [];
        foreach ($rows as $row) {
            $distance = $row->typed === $started ? SpellingDistance::toStart($row->typed, $row->word) : SpellingDistance::between($row->typed, $row->word);
            if ($distance <= (mb_strlen($row->typed) < 5 ? 1 : 2)) {
                // Among equally near words the one of most products comes first.
                $found[$row->typed][$row->word] = [$distance, -max($row->products, -($found[$row->typed][$row->word][1] ?? 0)), $row->word];
            }
        }

        $near = [];
        foreach ($wrong as $word) {
            $words = $found[$word] ?? [];
            uasort($words, fn (array $a, array $b): int => $a <=> $b);
            $near[$word] = array_map(fn (array $rank): int => $rank[0], array_slice($words, 0, self::PER_WORD, true));
        }

        return $near;
    }

    /** @param  non-empty-array<string, int>  $found */
    private function isSure(string $typed, array $found): bool
    {
        $distances = array_values($found);
        $length = mb_strlen($typed);

        return $distances[0] <= ($length < 4 ? 0 : ($length < 8 ? 1 : 2)) && ($distances[1] ?? 99) > $distances[0];
    }
}
