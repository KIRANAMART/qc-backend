<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Products;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\VendorCatalog\ListShopBrands;
use App\Modules\Catalog\Http\Requests\Vendor\Products\ListShopBrandsRequest;
use App\Modules\Catalog\Http\Resources\Vendor\ShopBrandResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Catalog
 */
final class ListShopBrandsController
{
    /**
     * List brands.
     *
     * A to Z, 20 per page (max 100). For the filter and as suggestions when you ask for a new product. Needs permission
     * listings.view.
     */
    public function __invoke(ListShopBrandsRequest $request, CurrentShop $shop, ListShopBrands $list): AnonymousResourceCollection
    {
        return ShopBrandResource::collection($list($shop->get(), $request->search(), $request->withProducts(), $request->perPage()));
    }
}
