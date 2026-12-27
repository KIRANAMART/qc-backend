<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Stores\Contracts\Serviceability\ShopPlace;

/** GET /customer/v1/catalog/home: main categories, then best offers and one row per main category (CAT-W5). */
final class BuildHomeFeed
{
    private const MAX_ROWS = 6;

    private const PRODUCTS_PER_ROW = 12;

    /** A shorter row looks broken. */
    private const MIN_PRODUCTS = 4;

    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly LoadRange $range,
        private readonly CategoryMenu $categories,
        private readonly DescribeShopProducts $describe,
    ) {}

    public function __invoke(ShopPlace $place): HomeFeed
    {
        $tree = ($this->tree)();
        $all = [];
        /** @var list<array{Category|null, list<RangeItem>}> $rows */
        $rows = [];
        foreach ($tree->childrenOf(null) as $main) {
            if ($tree->isVisible($main)) {
                $visible = array_flip($tree->visibleIds($main));
                $items = array_filter(($this->range)($place->serviceability, $tree, $main), fn (RangeItem $item): bool => isset($visible[$item->categoryId]));
                array_push($all, ...$items);
                $rows[] = [$main, ShopSort::Recommended->sort($this->inStock($items))];
            }
        }
        array_unshift($rows, [null, ShopSort::Discount->sort((new ShopFilters(offer: true))->apply($this->inStock($all)))]);

        // Where only local shops deliver there are few products, and one is better than none.
        $min = $place->serviceability->store === null ? 1 : self::MIN_PRODUCTS;
        $rows = array_slice(array_values(array_filter($rows, fn (array $row): bool => count($row[1]) >= $min)), 0, self::MAX_ROWS);

        return new HomeFeed($place, $this->categories->below($tree, null, $all), $this->withProducts($place, $rows, $min));
    }

    /**
     * @param  list<array{Category|null, list<RangeItem>}>  $rows
     * @return list<HomeRow>
     */
    private function withProducts(ShopPlace $place, array $rows, int $min): array
    {
        $ids = array_map(fn (array $row): array => array_map(fn (RangeItem $item): string => $item->productId, array_slice($row[1], 0, self::PRODUCTS_PER_ROW)), $rows);
        $products = [];
        foreach ($this->describe->byIds($place->serviceability, array_values(array_unique(array_merge(...$ids)))) as $product) {
            if ($product->inStock()) {
                $products[$product->product->id] = $product;
            }
        }

        $filled = [];
        foreach ($rows as $index => [$category]) {
            $inRow = array_values(array_intersect_key($products, array_flip($ids[$index])));
            // Sold out since the list was made.
            if ($inRow !== [] && count($inRow) >= $min) {
                $order = array_flip($ids[$index]);
                usort($inRow, fn (ShopProduct $a, ShopProduct $b): int => $order[$a->product->id] <=> $order[$b->product->id]);
                $filled[] = new HomeRow($category, $inRow);
            }
        }

        return $filled;
    }

    /**
     * @param  array<RangeItem>  $items
     * @return list<RangeItem>
     */
    private function inStock(array $items): array
    {
        return array_values(array_filter($items, fn (RangeItem $item): bool => $item->inStock));
    }
}
