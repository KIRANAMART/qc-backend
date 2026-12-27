<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;

/** In stock here, from the same category and then from the ones above it, the closest price first. */
final class FindSimilarProducts
{
    private const MAX = 12;

    /** Fewer are not worth a row. */
    private const MIN = 4;

    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly LoadRange $range,
        private readonly DescribeShopProducts $describe,
    ) {}

    /** @return list<ShopProduct> none, or at least 4 */
    public function __invoke(Serviceability $place, ShopProduct $to): array
    {
        $tree = ($this->tree)();
        $category = $tree->find($to->product->category_id);
        if ($category === null) {
            return [];
        }

        $path = $tree->path($category);
        $items = array_filter(($this->range)($place, $tree, $path[0]), fn (RangeItem $item): bool => $item->inStock && $item->productId !== $to->product->id);
        $price = $to->onCard()?->seller()->pricePaise;

        $ids = [];
        foreach (array_reverse($path) as $level) {
            $here = array_flip($tree->visibleIds($level));
            $inLevel = ShopSort::Recommended->sort(array_values(array_filter($items, fn (RangeItem $item): bool => isset($here[$item->categoryId]))));
            if ($price !== null) {
                usort($inLevel, fn (RangeItem $a, RangeItem $b): int => abs($a->pricePaise - $price) <=> abs($b->pricePaise - $price));
            }
            $ids = array_values(array_unique([...$ids, ...array_map(fn (RangeItem $item): string => $item->productId, $inLevel)]));
            if (count($ids) >= self::MAX) {
                break;
            }
        }

        $similar = array_values(array_filter($this->describe->byIds($place, array_slice($ids, 0, self::MAX)), fn (ShopProduct $product): bool => $product->inStock()));

        return count($similar) < self::MIN ? [] : $similar;
    }
}
