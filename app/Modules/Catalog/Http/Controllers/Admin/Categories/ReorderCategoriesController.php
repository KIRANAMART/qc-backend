<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Categories;

use App\Modules\Catalog\Application\Categories\DescribeCategories;
use App\Modules\Catalog\Application\Categories\ReorderCategories;
use App\Modules\Catalog\Http\Requests\Admin\Categories\ReorderCategoriesRequest;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Categories
 */
final class ReorderCategoriesController
{
    /**
     * Reorder the categories under one parent.
     *
     * Answers with the whole tree, like the list. 409 CATEGORY_ORDER_CONFLICT when someone added, removed or moved a
     * category there since you loaded it. Needs permission catalog.categories.edit and the "All cities" scope.
     */
    public function __invoke(ReorderCategoriesRequest $request, ReorderCategories $reorder, DescribeCategories $describe): AnonymousResourceCollection
    {
        $reorder($request->parentId(), $request->categoryIds(), $request->version());
        $list = $describe->all();

        return CategoryResource::collection($list->categories)->additional(['meta' => [
            /** @var int Categories in the whole tree. */
            'total' => count($list->categories),
            /** @var int Categories on level 1. */
            'main_categories' => $list->mainCategories,
            /** @var string Send it as version when you reorder the main categories. */
            'main_version' => $list->mainVersion,
        ]]);
    }
}
