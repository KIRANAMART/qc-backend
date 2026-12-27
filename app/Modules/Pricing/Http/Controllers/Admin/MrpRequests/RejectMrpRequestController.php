<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\MrpRequests;

use App\Modules\Pricing\Application\MrpRequests\DecideMrpRequest;
use App\Modules\Pricing\Application\MrpRequests\DescribeMrpRequests;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use App\Modules\Pricing\Http\Requests\Admin\MrpRequests\RejectMrpRequestRequest;
use App\Modules\Pricing\Http\Resources\MrpRequestResource;

/**
 * @tags MRP requests
 */
final class RejectMrpRequestController
{
    /**
     * Reject a new MRP.
     *
     * The vendor gets an SMS and sees the reason and message. 409 MRP_REQUEST_DECIDED. Needs permission catalog.products.edit and
     * the "All cities" scope.
     */
    public function __invoke(RejectMrpRequestRequest $request, MrpRequest $mrp_request, DecideMrpRequest $decide, DescribeMrpRequests $describe): MrpRequestResource
    {
        return new MrpRequestResource($describe->one($decide->reject($mrp_request, $request->reason(), $request->message())));
    }
}
