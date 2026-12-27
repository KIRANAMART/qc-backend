<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Categories;

use App\Modules\Catalog\Application\Categories\DescribeCategories;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Http\Resources\CategoryResource;

/**
 * @tags Categories
 */
final class ShowCategoryController
{
    /**
     * Show a category.
     *
     * Needs permission catalog.categories.view.
     */
    public function __invoke(Category $category, DescribeCategories $describe): CategoryResource
    {
        return new CategoryResource($describe->one($category));
    }
}
