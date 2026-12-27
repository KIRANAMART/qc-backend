<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Domain\Models\Category;

final class DescribeCategories
{
    public function __construct(
        private readonly LoadCategoryTree $load,
        private readonly CountsProducts $products,
    ) {}

    /** GET /admin/v1/catalog/categories: no paging, the tree is small. */
    public function all(): CategoryList
    {
        $tree = ($this->load)();
        $perCategory = $this->products->perCategory();

        return new CategoryList(
            categories: array_map(fn (Category $category): CategoryView => $this->view($tree, $category, $perCategory), $tree->inOrder()),
            mainCategories: count($tree->childrenOf(null)),
            mainVersion: $tree->orderVersion(null),
        );
    }

    public function one(Category $category): CategoryView
    {
        $tree = ($this->load)();

        return $this->view($tree, $tree->find($category->id) ?? $category, $this->products->perCategory());
    }

    /** @param  array<string, int>  $perCategory */
    private function view(CategoryTree $tree, Category $category, array $perCategory): CategoryView
    {
        return new CategoryView(
            category: $category,
            path: $tree->path($category),
            group: $tree->groupOf($category),
            visible: $tree->isVisible($category),
            products: $tree->productsIn($category, $perCategory),
            subCategories: count($tree->branch($category)) - 1,
            childrenVersion: $tree->orderVersion($category->id),
        );
    }
}
