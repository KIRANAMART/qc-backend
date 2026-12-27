<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\ProductRequests;

use App\Modules\Catalog\Application\ProductRequests\DescribeProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Http\Resources\ProductRequestResource;

/**
 * @tags Product requests
 */
final class ShowProductRequestController
{
    /**
     * Show a product request.
     *
     * By id or number (NP-000214), with catalog products that may be the same. Links to photos end after a few minutes.
     * Needs permission catalog.approvals.view.
     */
    public function __invoke(VendorProductRequest $productRequest, DescribeProductRequest $describe): ProductRequestResource
    {
        return new ProductRequestResource($describe($productRequest));
    }
}
