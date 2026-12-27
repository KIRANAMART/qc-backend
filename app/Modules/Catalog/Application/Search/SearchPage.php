<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Shop\FilterChoice;
use App\Modules\Catalog\Application\Shop\FilterMenu;
use App\Modules\Catalog\Application\Shop\ShopProduct;
use App\Modules\Stores\Contracts\Serviceability\ShopPlace;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class SearchPage
{
    /**
     * @param  list<FilterChoice>  $categories
     * @param  LengthAwarePaginator<int, ShopProduct>  $products
     */
    public function __construct(
        public ShopPlace $place,
        public SearchAnswer $answer,
        /** Before filters. */
        public int $allProducts,
        public FilterMenu $filters,
        public array $categories,
        public ?MoreProducts $more,
        public LengthAwarePaginator $products,
        /** Page 1 without filters: a new search, and not a look around in an old one. */
        public bool $newSearch,
    ) {}
}
