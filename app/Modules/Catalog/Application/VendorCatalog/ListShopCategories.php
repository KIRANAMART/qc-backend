<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorCatalog;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Listings\ShopCategories;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Partners\Contracts\ProductGroup;
use App\Modules\Partners\Contracts\VendorShop;

/** GET /vendor/v1/catalog/categories: for the filter and the request form. */
final class ListShopCategories
{
    public function __construct(private readonly LoadCategoryTree $tree) {}

    /** @return list<ShopCategory> in shop order, each branch from top to bottom */
    public function __invoke(VendorShop $shop): array
    {
        $tree = ($this->tree)();

        return array_map(fn (Category $category): ShopCategory => new ShopCategory(
            category: $category,
            path: array_map(fn (Category $step): string => $step->name, $tree->path($category)),
            holdsProducts: ShopCategories::holdsProducts($tree, $category),
            food: $tree->isFood($category),
            medicine: $tree->groupOf($category) === ProductGroup::BasicMedicines,
        ), ShopCategories::sellable($tree, $shop));
    }
}
