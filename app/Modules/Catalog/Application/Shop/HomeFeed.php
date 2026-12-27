<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Stores\Contracts\Serviceability\ShopPlace;

final readonly class HomeFeed
{
    /**
     * @param  list<MenuCategory>  $categories  main ones
     * @param  list<HomeRow>  $rows
     */
    public function __construct(
        public ShopPlace $place,
        public array $categories,
        public array $rows,
    ) {}
}
