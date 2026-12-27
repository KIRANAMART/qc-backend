<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\VendorRequests\DescribeVendorRequest;
use App\Modules\Catalog\Application\VendorRequests\SendRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Http\Requests\Vendor\ProductRequests\SendProductRequestAgainRequest;
use App\Modules\Catalog\Http\Resources\Vendor\OwnProductRequestResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags My product requests
 */
final class SendProductRequestAgainController
{
    /**
     * Send a request again.
     *
     * After you took it back, or when we rejected it for a reason you can fix. Makes a new request with a new number that
     * points to the old one. 409 PRODUCT_REQUEST_CANT_SEND_AGAIN, or PRODUCT_REQUEST_ALREADY_SENT_AGAIN (with next); the rest
     * is as for a new request. Needs permission listings.manage; 404 for a request of another vendor.
     *
     * @status 201
     *
     * @response array{data: OwnProductRequestResource}
     */
    public function __invoke(SendProductRequestAgainRequest $request, VendorProductRequest $productRequest, CurrentShop $shop, SendRequest $send, DescribeVendorRequest $describe): JsonResponse
    {
        $vendor = $shop->get();
        $sent = $send($vendor, $request->requestData(), $productRequest);

        return (new OwnProductRequestResource($describe($vendor, $sent->request)))->response()->setStatusCode($sent->new ? 201 : 200);
    }
}
