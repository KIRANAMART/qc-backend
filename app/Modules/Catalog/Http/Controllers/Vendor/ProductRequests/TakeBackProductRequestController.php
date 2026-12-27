<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\VendorRequests\DescribeVendorRequest;
use App\Modules\Catalog\Application\VendorRequests\TakeBackRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Http\Resources\Vendor\OwnProductRequestResource;

/**
 * @tags My product requests
 */
final class TakeBackProductRequestController
{
    /**
     * Take a request back.
     *
     * Only while it waits. You can change it and send it again. Safe to repeat. 409 PRODUCT_REQUEST_ALREADY_DECIDED when we
     * were faster. Needs permission listings.manage; 404 for a request of another vendor.
     */
    public function __invoke(VendorProductRequest $productRequest, CurrentShop $shop, TakeBackRequest $takeBack, DescribeVendorRequest $describe): OwnProductRequestResource
    {
        $vendor = $shop->get();

        return new OwnProductRequestResource($describe($vendor, $takeBack($vendor, $productRequest)));
    }
}
