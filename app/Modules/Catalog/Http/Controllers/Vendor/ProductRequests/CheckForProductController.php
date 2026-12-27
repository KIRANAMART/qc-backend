<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\VendorRequests\CheckForProduct;
use App\Modules\Catalog\Http\Requests\Vendor\ProductRequests\CheckForProductRequest;
use App\Modules\Catalog\Http\Resources\Vendor\CheckedProductResource;

/**
 * @tags My product requests
 */
final class CheckForProductController
{
    /**
     * Check if we have a product already.
     *
     * By barcode or name, before you ask for a new one. Requests of other vendors are never shown. Needs permission
     * listings.view.
     */
    public function __invoke(CheckForProductRequest $request, CurrentShop $shop, CheckForProduct $check): CheckedProductResource
    {
        return new CheckedProductResource($check($shop->get(), $request->search()));
    }
}
