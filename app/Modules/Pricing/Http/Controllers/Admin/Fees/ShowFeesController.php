<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Fees;

use App\Modules\Pricing\Application\Fees\ListPlaceFees;
use App\Modules\Pricing\Http\Requests\Admin\Fees\ShowFeesRequest;
use App\Modules\Pricing\Http\Resources\Settings\PlaceFeesResource;

/**
 * @tags Fees
 */
final class ShowFeesController
{
    /**
     * Show the fees of a place.
     *
     * The delivery fee, and the small cart and handling fees, that count there: the own ones of the store, else of the city, else the
     * default. A place outside your cities is 404. Needs permission pricing.fees.view.
     */
    public function __invoke(ShowFeesRequest $request, ListPlaceFees $list): PlaceFeesResource
    {
        return new PlaceFeesResource($list->one($request->scopeType(), $request->scopeId()));
    }
}
