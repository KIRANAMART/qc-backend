<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Domain\Models\Category;

final readonly class HomeRow
{
    /** @param  non-empty-list<ShopProduct>  $products */
    public function __construct(
        /** Null = best offers. */
        public ?Category $category,
        public array $products,
    ) {}
}
