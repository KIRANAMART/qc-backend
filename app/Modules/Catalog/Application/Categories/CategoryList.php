<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

/** The whole tree as a flat list in display order. */
final readonly class CategoryList
{
    /** @param  list<CategoryView>  $categories */
    public function __construct(
        public array $categories,
        public int $mainCategories,
        public string $mainVersion,
    ) {}
}
