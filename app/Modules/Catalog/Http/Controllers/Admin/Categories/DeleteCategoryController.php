<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Categories;

use App\Modules\Catalog\Application\Categories\DeleteCategory;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Illuminate\Http\Response;

/**
 * @tags Categories
 */
final class DeleteCategoryController
{
    /**
     * Delete a category.
     *
     * 409 CATEGORY_NOT_EMPTY (with both numbers) while it has products or sub-categories, CATEGORY_USED_BY_ATTRIBUTES
     * while attributes are used in it. Its web address stays taken. Needs permission catalog.categories.delete and the
     * "All cities" scope.
     */
    public function __invoke(CatalogChangeRequest $request, Category $category, DeleteCategory $delete): Response
    {
        $delete($category);

        return response()->noContent();
    }
}
