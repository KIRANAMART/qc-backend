<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Media\SummarizeImages;
use App\Modules\Catalog\Domain\Models\Category;

/** Menus of the shop: only categories with something in stock at the place. */
final class CategoryMenu
{
    public function __construct(private readonly SummarizeImages $images) {}

    /**
     * @param  list<RangeItem>  $items  everything sold in this branch
     * @param  Category|null  $open  stays in the menu while the customer is in it, also when it is empty
     * @return list<MenuCategory> in the order staff set
     */
    public function below(CategoryTree $tree, ?Category $parent, array $items, ?Category $open = null): array
    {
        $inStock = [];
        foreach ($items as $item) {
            if ($item->inStock) {
                $inStock[$item->categoryId] = true;
            }
        }

        $shown = array_values(array_filter($tree->childrenOf($parent?->id), fn (Category $category): bool => $tree->isVisible($category)
            && ($category->id === $open?->id || array_any($tree->visibleIds($category), fn (string $id): bool => isset($inStock[$id])))));
        $images = $this->images->many(array_map(fn (Category $category): ?string => $category->image_id, $shown));

        return array_map(fn (Category $category): MenuCategory => new MenuCategory($category, $images[$category->image_id ?? ''] ?? null), $shown);
    }
}
