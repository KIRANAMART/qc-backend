<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Shop\FindSimilarProducts;
use App\Modules\Catalog\Application\Shop\RangeItem;
use App\Modules\Partners\Contracts\ProductGroup;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;

/** Products below a search with few, sold out or no results. Never next to medicines, like on the product page. */
final class FindMoreProducts
{
    /** With this many results the page is full enough. */
    public const ENOUGH = 5;

    public function __construct(private readonly FindSimilarProducts $similar) {}

    /** @param  list<RangeItem>  $results  best first, without filters */
    public function __invoke(Serviceability $place, CategoryTree $tree, SearchAnswer $answer, array $results): ?MoreProducts
    {
        $soldOut = ! array_any($results, fn (RangeItem $item): bool => $item->inStock);
        $category = $tree->find($results[0]->categoryId ?? $answer->elsewhereCategoryId);
        if ($category === null || (count($results) >= self::ENOUGH && ! $soldOut) || $tree->groupOf($category) === ProductGroup::BasicMedicines) {
            return null;
        }

        $reason = match (true) {
            $results === [] => MoreReason::Similar,
            $soldOut => MoreReason::InStock,
            default => MoreReason::SameCategory,
        };
        $products = $this->similar->inCategory($place, $category->id, array_map(fn (RangeItem $item): string => $item->productId, $results),
            alsoAbove: $reason !== MoreReason::SameCategory);

        return $products === [] ? null : new MoreProducts($reason, $category, $products);
    }
}
