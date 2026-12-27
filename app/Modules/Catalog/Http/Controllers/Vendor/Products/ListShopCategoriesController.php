<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Products;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\VendorCatalog\ListShopCategories;
use App\Modules\Catalog\Http\Resources\Vendor\ShopCategoryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Catalog
 */
final class ListShopCategoriesController
{
    /**
     * List the categories I can sell in.
     *
     * A flat list in shop order, each main category followed by what is below it. Needs permission listings.view.
     *
     * @return AnonymousResourceCollection<ShopCategoryResource>
     */
    public function __invoke(CurrentShop $shop, ListShopCategories $list): AnonymousResourceCollection
    {
        return ShopCategoryResource::collection($list($shop->get()));
    }
}
