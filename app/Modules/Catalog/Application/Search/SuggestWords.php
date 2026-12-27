<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** Words to search next, taken from the names of products in stock here: "mil" gives milk, milk powder, millet flour. */
final class SuggestWords
{
    private const MAX = 5;

    /** A suggestion does not end with one of these. */
    private const JOINING = ['and', 'with', 'for', 'of', 'in', 'the', 'a', 'to', 'n', 'no'];

    public function __construct(private readonly BlockedWords $blocked) {}

    /**
     * @param  array<string, SearchHit>  $hits
     * @param  list<string>  $popular  at this store, best first
     * @return list<SuggestedWord>
     */
    public function __invoke(SearchTerms $terms, array $hits, array $popular): array
    {
        $counts = [];
        $meaningOf = [];
        foreach ($this->wanted($terms) as [$wanted, $word]) {
            foreach ($hits as $hit) {
                if ($hit->item->inStock) {
                    foreach ($this->from($hit->match, $wanted) as $text) {
                        $counts[$text] = ($counts[$text] ?? 0) + 1;
                        $meaningOf[$text] ??= $word;
                    }
                }
            }
        }

        $texts = array_map(strval(...), array_keys($counts));
        usort($texts, fn (string $a, string $b): int => [$counts[$b], strlen($a), $a] <=> [$counts[$a], strlen($b), $b]);
        $started = $terms->words();

        $words = [];
        foreach ([...array_filter($popular, fn (string $text): bool => $started !== '' && str_starts_with($text, $started)), ...$texts] as $text) {
            // "egg" and "eggs" are one suggestion.
            $key = rtrim($text, 's');
            if (! isset($words[$key]) && ! $this->blocked->in($text)) {
                $words[$key] = new SuggestedWord($text, $meaningOf[$text] ?? null);
            }
        }

        return array_slice(array_values($words), 0, self::MAX);
    }

    /** @return list<array{non-empty-list<string>, string|null}> words to look for, and the word of the list behind them */
    private function wanted(SearchTerms $terms): array
    {
        if ($terms->parts === []) {
            return [];
        }

        $wanted = [[explode(' ', $terms->words()), null]];
        foreach ($terms->parts as $index => $part) {
            foreach ($part->meanings as $meaning) {
                $parts = array_map(fn (SearchPart $other): string => $other->typed, $terms->parts);
                $parts[$index] = $meaning->means;
                $wanted[] = [explode(' ', implode(' ', $parts)), $meaning->word];
            }
        }

        return $wanted;
    }

    /**
     * @param  non-empty-list<string>  $wanted
     * @return list<string> the words as the product has them, alone and with the next word
     */
    private function from(ProductMatch $match, array $wanted): array
    {
        foreach ($match->names as $part) {
            $name = explode(' ', $part);
            for ($start = 0; $start + count($wanted) <= count($name); $start++) {
                if ($this->startsWith(array_slice($name, $start, count($wanted)), $wanted)) {
                    $texts = [implode(' ', array_slice($name, $start, count($wanted)))];
                    $next = $name[$start + count($wanted)] ?? null;
                    if ($next !== null && ! ctype_digit($next) && ! in_array($next, self::JOINING, true)) {
                        $texts[] = "{$texts[0]} {$next}";
                    }

                    return $texts;
                }
            }
        }

        return $match->brand !== null && str_starts_with($match->brand, implode(' ', $wanted)) ? [$match->brand] : [];
    }

    /**
     * @param  list<string>  $words
     * @param  non-empty-list<string>  $wanted  the last one may be only the start
     */
    private function startsWith(array $words, array $wanted): bool
    {
        $last = count($wanted) - 1;

        return array_all($wanted, fn (string $word, int $index): bool => $index === $last ? str_starts_with($words[$index], $word) : $words[$index] === $word);
    }
}
