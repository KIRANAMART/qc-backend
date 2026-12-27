<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use Illuminate\Support\Facades\DB;

/** Writes SearchTerms as tsquery texts for the index of IndexProducts. The words hold only letters and digits (SearchText). */
final class SearchQueryText
{
    /** From this length on, a finished word also fits the start of a longer one. */
    private const MIN_START = 3;

    /** @param  array<string, string>  $stems  word => without its ending */
    private function __construct(
        private readonly SearchTerms $terms,
        private readonly bool $starts,
        private readonly array $stems,
    ) {}

    /** @param  bool  $starts  the start of a word is enough: "choc" fits chocolate */
    public static function for(SearchTerms $terms, bool $starts): self
    {
        $texts = [];
        foreach ($terms->parts as $part) {
            $texts[] = $part->typed;
            foreach ($part->meanings as $meaning) {
                array_push($texts, $meaning->means, (string) $meaning->except);
            }
        }
        $words = array_values(array_unique(array_filter(explode(' ', implode(' ', $texts)), fn (string $word): bool => $word !== '')));

        return new self($terms, $starts, DB::table(DB::raw('jsonb_array_elements_text(?::jsonb) as word'))->setBindings([json_encode($words, JSON_THROW_ON_ERROR)])
            ->selectRaw('word, catalog.search_stems(word) as stem')->pluck('stem', 'word')->all());
    }

    /**
     * @param  'A'|'AB'|'C'|''  $where  A = name, B = brand, C = category, '' = anywhere
     * @param  bool  $meanings  other meanings fit too
     */
    public function query(string $where = '', bool $meanings = true): string
    {
        $last = $this->terms->unfinished ? count($this->terms->parts) - 1 : null;

        return implode(' & ', array_map(function (SearchPart $part, int $index) use ($where, $meanings, $last): string {
            $listed = $part->meanings !== [];
            $ways = [implode(' & ', array_map(fn (string $word): string => $this->typed($word, $where, $index === $last, $listed), explode(' ', $part->typed)))];
            foreach ($meanings ? $part->meanings : [] as $meaning) {
                $ways[] = $this->phrase($meaning->means, $where).($meaning->except === null ? '' : ' & !('.$this->phrase($meaning->except, '').')');
            }

            return '('.implode(' | ', array_map(fn (string $way): string => "({$way})", $ways)).')';
        }, $this->terms->parts, array_keys($this->terms->parts)));
    }

    /** One of the words is enough: "cow milk" in the category Milk. Whole words only: "mi" says nothing about a category yet. */
    public function anyInCategory(): string
    {
        return implode(' | ', array_map(
            fn (SearchPart $part): string => (new self(new SearchTerms([$part]), false, $this->stems))->query('C'),
            $this->terms->parts,
        ));
    }

    /** @return list<string> the words without endings, as typed and with every first other meaning */
    public function phrases(): array
    {
        $phrases = [''];
        foreach ($this->terms->parts as $part) {
            $ways = [$part->typed, ...array_map(fn (SearchMeaning $meaning): string => $meaning->means, $part->meanings)];
            $longer = [];
            foreach ($phrases as $phrase) {
                foreach ($ways as $way) {
                    $longer[] = trim($phrase.' '.implode(' ', array_map(fn (string $word): string => $this->stems[$word], explode(' ', $way))));
                }
            }
            $phrases = array_slice($longer, 0, 16);
        }

        return $phrases;
    }

    /** @param  bool  $listed  from the word list, so mostly not English: "ande" (eggs) without its ending would be "and" */
    private function typed(string $word, string $where, bool $unfinished, bool $listed): string
    {
        $whole = "'".($listed ? $word : $this->stems[$word])."'".($where === '' ? '' : ":{$where}");

        return $this->starts && ($unfinished || mb_strlen($word) >= self::MIN_START) ? "({$whole} | '{$word}':*{$where})" : $whole;
    }

    private function phrase(string $words, string $where): string
    {
        return '('.implode(' <-> ', array_map(fn (string $word): string => "'{$this->stems[$word]}'".($where === '' ? '' : ":{$where}"), explode(' ', $words))).')';
    }
}
