<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\VendorRequests\DescribeVendorRequest;
use App\Modules\Catalog\Application\VendorRequests\SendRequest;
use App\Modules\Catalog\Http\Requests\Vendor\ProductRequests\ProductRequestRequest;
use App\Modules\Catalog\Http\Resources\Vendor\OwnProductRequestResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags My product requests
 */
final class SendProductRequestController
{
    /**
     * Ask for a new product.
     *
     * Our staff check it and you get an SMS with the answer. Upload the photos first. The same form again (double click)
     * answers 200 with the request that is there. 400 with duplicates when a barcode is in the catalog already. 403
     * VENDOR_GROUP_NOT_ALLOWED or DRUG_LICENCE_NOT_VALID, 409 PRODUCT_REQUEST_LIMIT_REACHED. Needs permission
     * listings.manage.
     *
     * @status 201
     *
     * @response array{data: OwnProductRequestResource}
     */
    public function __invoke(ProductRequestRequest $request, CurrentShop $shop, SendRequest $send, DescribeVendorRequest $describe): JsonResponse
    {
        $vendor = $shop->get();
        $sent = $send($vendor, $request->requestData());

        return (new OwnProductRequestResource($describe($vendor, $sent->request)))->response()->setStatusCode($sent->new ? 201 : 200);
    }
}
