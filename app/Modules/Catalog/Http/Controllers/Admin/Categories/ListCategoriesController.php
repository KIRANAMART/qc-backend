<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Categories;

use App\Modules\Catalog\Application\Categories\DescribeCategories;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Categories
 */
final class ListCategoriesController
{
    /**
     * List all categories.
     *
     * The whole tree as a flat list in display order: every category is followed by what is below it. No paging. Needs
     * permission catalog.categories.view.
     */
    public function __invoke(DescribeCategories $describe): AnonymousResourceCollection
    {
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
