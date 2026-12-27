<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** The answer to typed words at a place, before filters, order and pages. */
final readonly class SearchAnswer
{
    /**
     * @param  SearchTerms  $terms  what the hits are for: as typed, or corrected
     * @param  array<string, SearchHit>  $hits  by product id
     * @param  list<string>  $didYouMean
     * @param  string|null  $elsewhereCategoryId  of the best match nobody sells here
     */
    public function __construct(
        public SearchOutcome $outcome,
        public SearchTerms $terms,
        public array $hits = [],
        public array $didYouMean = [],
        public ?string $elsewhereCategoryId = null,
    ) {}

    /** False when a size was typed and nothing here has it, so other sizes are shown. Null without a size. */
    public function sizeFound(): ?bool
    {
        return $this->terms->size === null || $this->hits === [] ? null : array_first($this->hits)->sizeId !== null;
    }

    /** @return list<SearchMeaning> those that brought products the typed words alone would not */
    public function usedMeanings(): array
    {
        if (array_all($this->hits, fn (SearchHit $hit): bool => $hit->match->asTyped)) {
            return [];
        }

        $used = [];
        foreach ($this->terms->parts as $part) {
            foreach ($part->meanings as $meaning) {
                if (array_any($this->hits, fn (SearchHit $hit): bool => ! $hit->match->asTyped && self::has($hit->match, $meaning))) {
                    $used[] = $meaning;
                }
            }
        }

        // Found through the category only ("sabzi" in Vegetables).
        return $used !== [] ? $used : array_values(array_filter(array_map(fn (SearchPart $part): ?SearchMeaning => $part->meanings[0] ?? null, $this->terms->parts)));
    }

    /** From the start of a word; the ending can differ, "egg" and "eggs". */
    private static function has(ProductMatch $match, SearchMeaning $meaning): bool
    {
        return str_contains(' '.implode(' ', $match->names)." {$match->brand}", ' '.$meaning->means);
    }
}
