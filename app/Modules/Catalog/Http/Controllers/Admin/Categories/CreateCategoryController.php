<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Categories;

use App\Modules\Catalog\Application\Categories\CreateCategory;
use App\Modules\Catalog\Application\Categories\DescribeCategories;
use App\Modules\Catalog\Http\Requests\Admin\Categories\CreateCategoryRequest;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Categories
 */
final class CreateCategoryController
{
    /**
     * Create a category.
     *
     * It goes last under its parent. 409 CATEGORY_HAS_PRODUCTS when the parent holds products, CATEGORY_TOO_DEEP below
     * level 3. Needs permission catalog.categories.create and the "All cities" scope.
     *
     * @status 201
     */
    public function __invoke(CreateCategoryRequest $request, CreateCategory $create, DescribeCategories $describe): JsonResponse
    {
        return (new CategoryResource($describe->one($create($request->categoryData()))))
            ->response()
            ->setStatusCode(201);
    }
}
