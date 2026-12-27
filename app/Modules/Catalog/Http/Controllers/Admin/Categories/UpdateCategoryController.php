<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Categories;

use App\Modules\Catalog\Application\Categories\DescribeCategories;
use App\Modules\Catalog\Application\Categories\UpdateCategory;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Http\Requests\Admin\Categories\UpdateCategoryRequest;
use App\Modules\Catalog\Http\Resources\CategoryResource;

/**
 * @tags Categories
 */
final class UpdateCategoryController
{
    /**
     * Update a category.
     *
     * All fields of the edit form. Another parent moves the category with everything below it. 409
     * CATEGORY_VERSION_CONFLICT, CATEGORY_HAS_PRODUCTS, CATEGORY_TOO_DEEP, CATEGORY_GROUP_LOCKED (products inside) or
     * CATEGORY_USED_BY_ATTRIBUTES. Needs permission catalog.categories.edit and the "All cities" scope.
     */
    public function __invoke(UpdateCategoryRequest $request, Category $category, UpdateCategory $update, DescribeCategories $describe): CategoryResource
    {
        return new CategoryResource($describe->one($update($category, $request->categoryData(), $request->version())));
    }
}
