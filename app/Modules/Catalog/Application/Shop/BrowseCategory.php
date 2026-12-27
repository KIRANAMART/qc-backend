<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Stores\Contracts\Serviceability\ShopPlace;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

/** GET /customer/v1/catalog/categories/{slug}/products */
final class BrowseCategory
{
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly LoadRange $range,
        private readonly BuildFilterMenu $menu,
        private readonly CategoryMenu $categories,
        private readonly DescribeShopProducts $describe,
    ) {}

    public function __invoke(ShopPlace $place, string $slug, ShopFilters $filters, ShopSort $sort, int $page, int $perPage): CategoryPage
    {
        $tree = ($this->tree)();
        $category = $tree->bySlug($slug);
        if ($category === null || ! $tree->isVisible($category)) {
            throw (new ModelNotFoundException)->setModel(Category::class, [$slug]);
        }

        $path = $tree->path($category);
        $inMain = ($this->range)($place->serviceability, $tree, $path[0]);
        $here = array_flip($tree->visibleIds($category));
        $items = array_values(array_filter($inMain, fn (RangeItem $item): bool => isset($here[$item->categoryId])));

        $found = $sort->sort($filters->apply($items));
        $shown = array_map(fn (RangeItem $item): string => $item->productId, array_slice($found, ($page - 1) * $perPage, $perPage));

        return new CategoryPage(
            place: $place,
            category: $category,
            path: $path,
            subCategories: $this->categories->below($tree, $path[0], $inMain, $path[1] ?? null),
            thirdLevel: isset($path[1]) ? $this->categories->below($tree, $path[1], $inMain, $path[2] ?? null) : [],
            allProducts: count($items),
            filters: ($this->menu)($items, $filters),
            products: (new LengthAwarePaginator($this->describe->byIds($place->serviceability, $shown), count($found), $perPage, $page,
                ['path' => Paginator::resolveCurrentPath()]))->withQueryString(),
        );
    }
}
