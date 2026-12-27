<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\VendorRequests\DescribeVendorRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Http\Resources\Vendor\OwnProductRequestResource;

/**
 * @tags My product requests
 */
final class ShowOwnProductRequestController
{
    /**
     * Show one of my requests.
     *
     * By id or number (NP-000214): what was sent, our answer, and what you sell of it. Needs permission listings.view; 404
     * for a request of another vendor.
     */
    public function __invoke(VendorProductRequest $productRequest, CurrentShop $shop, DescribeVendorRequest $describe): OwnProductRequestResource
    {
        return new OwnProductRequestResource($describe($shop->get(), $productRequest));
    }
}
