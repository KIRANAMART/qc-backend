<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\ProductRequests;

use App\Modules\Catalog\Application\ProductRequests\ApproveAsNewProduct;
use App\Modules\Catalog\Application\ProductRequests\DescribeProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Http\Requests\Admin\ProductRequests\ApproveProductRequestRequest;
use App\Modules\Catalog\Http\Resources\ProductRequestResource;

/**
 * @tags Product requests
 */
final class ApproveProductRequestController
{
    /**
     * Approve a request as a new product.
     *
     * Makes an active product and links the vendor to its sizes, once: sending it again answers with the saved result.
     * 400 as for a new product, with the products that already use the name or a barcode (duplicates). 409
     * PRODUCT_REQUEST_ALREADY_DECIDED, PRODUCT_REQUEST_WITHDRAWN, or VENDOR_GROUP_NOT_ALLOWED when the vendor may not
     * sell this kind of product. Needs permission catalog.approvals.approve and the "All cities" scope.
     */
    public function __invoke(ApproveProductRequestRequest $request, VendorProductRequest $productRequest, ApproveAsNewProduct $approve, DescribeProductRequest $describe): ProductRequestResource
    {
        return new ProductRequestResource($describe($approve($productRequest, $request->productData(), $request->sentSizes())));
    }
}
