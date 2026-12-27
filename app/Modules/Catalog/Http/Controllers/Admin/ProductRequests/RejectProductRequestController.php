<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\ProductRequests;

use App\Modules\Catalog\Application\ProductRequests\DescribeProductRequest;
use App\Modules\Catalog\Application\ProductRequests\RejectRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Http\Requests\Admin\ProductRequests\RejectProductRequestRequest;
use App\Modules\Catalog\Http\Resources\ProductRequestResource;

/**
 * @tags Product requests
 */
final class RejectProductRequestController
{
    /**
     * Reject a request.
     *
     * The vendor gets an SMS with the reason. Safe to send again. 409 PRODUCT_REQUEST_ALREADY_DECIDED or
     * PRODUCT_REQUEST_WITHDRAWN. Needs permission catalog.approvals.approve and the "All cities" scope.
     */
    public function __invoke(RejectProductRequestRequest $request, VendorProductRequest $productRequest, RejectRequest $reject, DescribeProductRequest $describe): ProductRequestResource
    {
        return new ProductRequestResource($describe($reject($productRequest, $request->reason(), $request->vendorMessage())));
    }
}
