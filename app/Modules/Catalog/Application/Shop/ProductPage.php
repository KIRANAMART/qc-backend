<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Application\Products\ProductView;
use App\Modules\Stores\Contracts\Serviceability\ShopPlace;

final readonly class ProductPage
{
    /** @param  list<ShopProduct>  $similar */
    public function __construct(
        public ShopPlace $place,
        public ShopProduct $shown,
        public ProductView $view,
        public array $similar,
    ) {}
}
