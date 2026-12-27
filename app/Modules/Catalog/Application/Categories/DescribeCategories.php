<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Application\Media\SummarizeImages;
use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Domain\Models\Category;

final class DescribeCategories
{
    public function __construct(
        private readonly LoadCategoryTree $load,
        private readonly CountsProducts $products,
        private readonly SummarizeImages $images,
    ) {}

    /** GET /admin/v1/catalog/categories: no paging, the tree is small. */
    public function all(): CategoryList
    {
        $tree = ($this->load)();
        $perCategory = $this->products->perCategory();
        $categories = $tree->inOrder();
        $images = $this->images->many(array_map(fn (Category $category): ?string => $category->image_id, $categories));

        return new CategoryList(
            categories: array_map(fn (Category $category): CategoryView => $this->view($tree, $category, $perCategory, $images), $categories),
            mainCategories: count($tree->childrenOf(null)),
            mainVersion: $tree->orderVersion(null),
        );
    }

    public function one(Category $category): CategoryView
    {
        $tree = ($this->load)();

        $category = $tree->find($category->id) ?? $category;

        return $this->view($tree, $category, $this->products->perCategory(), $this->images->many([$category->image_id]));
    }

    /**
     * @param  array<string, int>  $perCategory
     * @param  array<string, ImageSummary>  $images
     */
    private function view(CategoryTree $tree, Category $category, array $perCategory, array $images): CategoryView
    {
        return new CategoryView(
            category: $category,
            path: $tree->path($category),
            group: $tree->groupOf($category),
            visible: $tree->isVisible($category),
            products: $tree->productsIn($category, $perCategory),
            subCategories: count($tree->branch($category)) - 1,
            childrenVersion: $tree->orderVersion($category->id),
            food: $tree->isFood($category),
            image: $images[$category->image_id ?? ''] ?? null,
        );
    }
}
