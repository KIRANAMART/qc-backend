<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\ProductRequests;

use App\Modules\Catalog\Application\ProductRequests\DescribeProductRequest;
use App\Modules\Catalog\Application\ProductRequests\MergeIntoProduct;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Http\Requests\Admin\ProductRequests\MergeProductRequestRequest;
use App\Modules\Catalog\Http\Resources\ProductRequestResource;

/**
 * @tags Product requests
 */
final class MergeProductRequestController
{
    /**
     * Approve a request by adding it to a product.
     *
     * For a product that is in the catalog already. Links the vendor to its pack sizes, and adds missing sizes and photos.
     * Safe to send again. 409 PRODUCT_NOT_ACTIVE, PRODUCT_REQUEST_ALREADY_DECIDED, PRODUCT_REQUEST_WITHDRAWN or
     * VENDOR_GROUP_NOT_ALLOWED. Needs permission catalog.approvals.approve and the "All cities" scope.
     */
    public function __invoke(MergeProductRequestRequest $request, VendorProductRequest $productRequest, MergeIntoProduct $merge, DescribeProductRequest $describe): ProductRequestResource
    {
        return new ProductRequestResource($describe($merge($productRequest, $request->productId(), $request->choices(), $request->addPhotos())));
    }
}
