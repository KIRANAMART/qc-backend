<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Vendor;

use App\Modules\Pricing\Application\MrpRequests\SendMrpRequest;
use App\Modules\Pricing\Http\Requests\Vendor\SendMrpRequestRequest;
use App\Modules\Pricing\Http\Resources\Vendor\OwnMrpRequestResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags My prices
 */
final class SendMrpRequestController
{
    /**
     * Ask for a new MRP.
     *
     * When your new packs have a higher printed MRP. We check the photo and answer by SMS. 409 MRP_NOT_HIGHER,
     * MRP_REQUEST_WAITING, MRP_NOT_PRINTED for loose items. 404 for a product of another vendor. Needs permission prices.manage.
     *
     * @status 201
     */
    public function __invoke(SendMrpRequestRequest $request, SendMrpRequest $send): JsonResponse
    {
        return (new OwnMrpRequestResource($send($request->listingId(), (int) $request->validated('mrp_paise'), $request->uploadId())))->response()->setStatusCode(201);
    }
}
