<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Fees;

use App\Modules\Pricing\Application\Fees\ListPlaceFees;
use App\Modules\Pricing\Application\Fees\SaveFees;
use App\Modules\Pricing\Http\Requests\Admin\Fees\SaveChargesRequest;
use App\Modules\Pricing\Http\Resources\Settings\PlaceFeesResource;

/**
 * @tags Fees
 */
final class SaveChargesController
{
    /**
     * Save the small cart and handling fees of a place.
     *
     * Send the whole set. Version 0 gives a city or store its own fees. Counts for new bills at once. 409 SETTING_VERSION_CONFLICT. Needs
     * permission pricing.fees.edit; the default also the "All cities" scope.
     */
    public function __invoke(SaveChargesRequest $request, SaveFees $save, ListPlaceFees $list): PlaceFeesResource
    {
        $place = $save($request->scopeType(), $request->scopeId(), $request->fees(), $request->version(), $request->note());

        return new PlaceFeesResource($list->one($place->type, $place->id));
    }
}
