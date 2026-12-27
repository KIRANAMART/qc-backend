<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Shop\DescribeShopProducts;
use App\Modules\Catalog\Application\Shop\RangeItem;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Stores\Contracts\Serviceability\ShopPlace;

/** GET /customer/v1/catalog/search/suggestions: words, one category and products while the customer types. */
final class SuggestSearches
{
    private const MAX_PRODUCTS = 3;

    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly AnswerSearch $answer,
        private readonly SuggestWords $words,
        private readonly ListPopularWords $popular,
        private readonly DescribeShopProducts $describe,
    ) {}

    public function __invoke(ShopPlace $place, string $text): Suggestions
    {
        $tree = ($this->tree)();
        $answer = ($this->answer)($place->serviceability, $tree, $text, typing: true);
        if ($answer->hits === []) {
            return new Suggestions($place, $answer->didYouMean !== [], array_map(fn (string $near): SuggestedWord => new SuggestedWord($near), $answer->didYouMean), null, null, []);
        }

        $items = SearchSort::BestMatch->sort(array_values(array_map(fn (SearchHit $hit): RangeItem => $hit->item, $answer->hits)), $answer->hits);
        $ids = array_map(fn (RangeItem $item): string => $item->productId, array_slice($items, 0, self::MAX_PRODUCTS));
        $category = $this->category($tree, $answer);

        return new Suggestions(
            place: $place,
            didYouMean: $answer->outcome === SearchOutcome::Corrected,
            words: ($this->words)($answer->terms, $answer->hits, $this->popular->known($place)),
            category: $category,
            parent: $tree->find($category?->parent_id),
            products: $this->describe->byIds($place->serviceability, $ids, array_filter(array_map(fn (SearchHit $hit): ?string => $hit->sizeId, $answer->hits))),
        );
    }

    /** One that is called like the words, else the one with most of the products. Only with something in stock. */
    private function category(CategoryTree $tree, SearchAnswer $answer): ?Category
    {
        $counts = [];
        foreach ($answer->hits as $hit) {
            if ($hit->item->inStock) {
                $counts[$hit->item->categoryId] = ($counts[$hit->item->categoryId] ?? 0) + 1;
            }
        }

        $best = null;
        $bestRank = [];
        foreach ($counts as $id => $count) {
            $category = $tree->find((string) $id);
            $rank = [$category !== null && $this->isCalled($category, $answer->terms) ? 1 : 0, $count];
            if ($category !== null && $rank > $bestRank) {
                [$best, $bestRank] = [$category, $rank];
            }
        }

        return $best;
    }

    private function isCalled(Category $category, SearchTerms $terms): bool
    {
        $name = ' '.SearchText::plain($category->name);

        return $terms->parts !== [] && array_all($terms->parts, fn (SearchPart $part): bool => str_contains($name, " {$part->typed}")
            || array_any($part->meanings, fn (SearchMeaning $meaning): bool => str_contains($name, " {$meaning->means}")));
    }
}
