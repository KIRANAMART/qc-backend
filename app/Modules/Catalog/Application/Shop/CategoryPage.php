<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Stores\Contracts\Serviceability\ShopPlace;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class CategoryPage
{
    /**
     * @param  list<Category>  $path  from the main category down to this one
     * @param  list<MenuCategory>  $subCategories  level 2 of the main category
     * @param  list<MenuCategory>  $thirdLevel  below the level 2 category the customer is in
     * @param  LengthAwarePaginator<int, ShopProduct>  $products
     */
    public function __construct(
        public ShopPlace $place,
        public Category $category,
        public array $path,
        public array $subCategories,
        public array $thirdLevel,
        /** Before filters. */
        public int $allProducts,
        public FilterMenu $filters,
        public LengthAwarePaginator $products,
    ) {}
}
