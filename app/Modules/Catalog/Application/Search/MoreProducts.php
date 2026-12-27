<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Shop\ShopProduct;
use App\Modules\Catalog\Domain\Models\Category;

final readonly class MoreProducts
{
    /** @param  non-empty-list<ShopProduct>  $products */
    public function __construct(
        public MoreReason $reason,
        /** They come from here; for the last two reasons also from the categories above. */
        public Category $category,
        public array $products,
    ) {}
}
