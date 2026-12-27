<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorCatalog;

use App\Modules\Catalog\Domain\Models\Category;

/** A category a vendor may sell from. */
final readonly class ShopCategory
{
    /** @param  list<string>  $path  names from the main category down */
    public function __construct(
        public Category $category,
        public array $path,
        public bool $holdsProducts,
        public bool $food,
        public bool $medicine,
    ) {}
}
