<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Domain\Models\Category;

final class LoadCategoryTree
{
    public function __invoke(): CategoryTree
    {
        return new CategoryTree(Category::query()->orderBy('position')->orderBy('id')->get());
    }
}
