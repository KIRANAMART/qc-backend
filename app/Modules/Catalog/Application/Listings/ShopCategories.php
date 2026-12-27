<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Partners\Contracts\VendorShop;

/** Which categories customers can see, and which of them this vendor may sell from. */
final class ShopCategories
{
    /** @return list<Category> visible and allowed, in the order of the shop */
    public static function sellable(CategoryTree $tree, VendorShop $shop): array
    {
        return array_values(array_filter($tree->inOrder(),
            fn (Category $category): bool => $tree->isVisible($category) && $shop->maySellNow($tree->groupOf($category))));
    }

    /** @return list<Category> visible, but of a product group this vendor may not sell (now) */
    public static function closed(CategoryTree $tree, VendorShop $shop): array
    {
        return array_values(array_filter($tree->inOrder(),
            fn (Category $category): bool => $tree->isVisible($category) && ! $shop->maySellNow($tree->groupOf($category))));
    }

    /**
     * @param  list<Category>  $categories
     * @return list<string>
     */
    public static function ids(array $categories): array
    {
        return array_map(fn (Category $category): string => $category->id, $categories);
    }

    /** Products sit only at the end of a branch, on level 2 or 3. */
    public static function holdsProducts(CategoryTree $tree, Category $category): bool
    {
        return $category->parent_id !== null && $tree->childrenOf($category->id) === [];
    }
}
