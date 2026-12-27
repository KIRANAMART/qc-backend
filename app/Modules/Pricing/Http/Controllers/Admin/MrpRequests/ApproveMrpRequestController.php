<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\MrpRequests;

use App\Modules\Pricing\Application\MrpRequests\DecideMrpRequest;
use App\Modules\Pricing\Application\MrpRequests\DescribeMrpRequests;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;
use App\Modules\Pricing\Http\Resources\MrpRequestResource;

/**
 * @tags MRP requests
 */
final class ApproveMrpRequestController
{
    /**
     * Approve a new MRP.
     *
     * Changes the MRP in the catalog, for everybody, and answers all vendors that asked for the same. No price goes up by itself:
     * old packs may not be sold for more than the MRP printed on them. 409 MRP_REQUEST_DECIDED, or MRP_NOT_HIGHER when the MRP in
     * the catalog went up meanwhile. Needs permission catalog.products.edit and the "All cities" scope.
     */
    public function __invoke(AllCitiesRequest $request, MrpRequest $mrp_request, DecideMrpRequest $decide, DescribeMrpRequests $describe): MrpRequestResource
    {
        return new MrpRequestResource($describe->one($decide->approve($mrp_request)));
    }
}
