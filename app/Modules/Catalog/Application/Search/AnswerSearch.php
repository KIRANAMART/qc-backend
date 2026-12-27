<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;

/**
 * Typed words => products sold at a place. Step by step, the next one only when the one before finds nothing in the
 * whole catalog: whole words, starts of words, nearest spelling.
 */
final class AnswerSearch
{
    private const MAX_NEAR = 3;

    public function __construct(
        private readonly ReadSearch $read,
        private readonly MatchProducts $match,
        private readonly FindHits $hits,
        private readonly CorrectSpelling $spelling,
    ) {}

    /** @param  bool  $typing  for suggestions: the last word may not be complete */
    public function __invoke(Serviceability $place, CategoryTree $tree, string $text, bool $typing = false): SearchAnswer
    {
        $terms = ($this->read)($text, $typing);
        $matches = $typing ? [] : ($this->match)($terms, $tree);
        $matches = $matches === [] && $terms->parts !== [] ? ($this->match)($terms, $tree, starts: true) : $matches;

        if ($matches !== []) {
            $hits = $this->here($place, $tree, $matches, $terms);
            if ($hits !== []) {
                return new SearchAnswer(SearchOutcome::Found, $terms, $hits);
            }
            if ($terms->parts !== []) {
                return new SearchAnswer(SearchOutcome::NotSoldHere, $terms, elsewhereCategoryId: $this->best($matches)->categoryId);
            }

            return new SearchAnswer(SearchOutcome::Nothing, $terms);
        }

        $correction = ($this->spelling)($terms, $typing);
        $didYouMean = [];
        foreach ($correction->near as $near) {
            $nearTerms = ($this->read)($near, $typing);
            $hits = $this->here($place, $tree, ($this->match)($nearTerms, $tree, $typing), $nearTerms);
            if ($hits !== [] && $near === $correction->sure) {
                return new SearchAnswer(SearchOutcome::Corrected, $nearTerms, $hits);
            }
            if ($hits !== []) {
                $didYouMean[] = $near;
            }
            if (count($didYouMean) === self::MAX_NEAR) {
                break;
            }
        }

        return new SearchAnswer($didYouMean === [] ? SearchOutcome::Nothing : SearchOutcome::DidYouMean, $terms, didYouMean: $didYouMean);
    }

    /**
     * @param  array<string, ProductMatch>  $matches
     * @return array<string, SearchHit> by product id
     */
    private function here(Serviceability $place, CategoryTree $tree, array $matches, SearchTerms $terms): array
    {
        $hits = [];
        foreach (($this->hits)($place, $tree, $matches, $terms) as $hit) {
            $hits[$hit->item->productId] = $hit;
        }

        return $hits;
    }

    /** @param  non-empty-array<string, ProductMatch>  $matches */
    private function best(array $matches): ProductMatch
    {
        $best = array_first($matches);
        foreach ($matches as $match) {
            $best = $match->fit < $best->fit ? $match : $best;
        }

        return $best;
    }
}
