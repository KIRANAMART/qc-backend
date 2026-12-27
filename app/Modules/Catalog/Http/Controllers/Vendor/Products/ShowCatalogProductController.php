<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Products;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\Listings\FindProductToSell;
use App\Modules\Catalog\Application\VendorCatalog\DescribeCatalogProducts;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Http\Resources\Vendor\CatalogProductDetailsResource;

/**
 * @tags Catalog
 */
final class ShowCatalogProductController
{
    /**
     * Show a product of the catalog.
     *
     * By id or number (PR-000482), with label and photos. 403 VENDOR_GROUP_NOT_ALLOWED or DRUG_LICENCE_NOT_VALID, 409
     * PRODUCT_NOT_ON_SALE when it was hidden. Needs permission listings.view.
     */
    public function __invoke(Product $product, CurrentShop $shop, FindProductToSell $find, DescribeCatalogProducts $describe): CatalogProductDetailsResource
    {
        $vendor = $shop->get();

        return new CatalogProductDetailsResource($describe->details($vendor, $find($vendor, $product->id)));
    }
}
