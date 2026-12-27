<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\MrpRequests;

use App\Modules\Pricing\Application\MrpRequests\DescribeMrpRequests;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;
use App\Modules\Pricing\Http\Resources\MrpRequestResource;

/**
 * @tags MRP requests
 */
final class ShowMrpRequestController
{
    /**
     * Show a request for a new MRP.
     *
     * By id or number (MR-000031). Needs permission catalog.products.edit and the "All cities" scope.
     */
    public function __invoke(AllCitiesRequest $request, MrpRequest $mrp_request, DescribeMrpRequests $describe): MrpRequestResource
    {
        return new MrpRequestResource($describe->one($mrp_request));
    }
}
