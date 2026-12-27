<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Partners\Contracts\ProductGroup;

/** A category with what its place in the tree means. */
final readonly class CategoryView
{
    /** @param  list<Category>  $path */
    public function __construct(
        public Category $category,
        public array $path,
        public ?ProductGroup $group,
        public bool $visible,
        public int $products,
        public int $subCategories,
        public string $childrenVersion,
        public bool $food,
        public ?ImageSummary $image,
    ) {}
}
