<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

enum ShopFilter
{
    case Offer;
    /** Delivered from our store, by whoever sells it. */
    case OurStore;
    case FoodType;
    case Brand;
    case Price;
    case Country;
    /** Only in search results. */
    case Category;
}
