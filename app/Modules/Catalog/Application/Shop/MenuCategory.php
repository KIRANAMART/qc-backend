<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Domain\Models\Category;

/** A category in a menu. */
final readonly class MenuCategory
{
    public function __construct(
        public Category $category,
        public ?ImageSummary $image,
    ) {}
}
