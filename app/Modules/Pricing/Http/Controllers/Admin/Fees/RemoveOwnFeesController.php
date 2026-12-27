<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Fees;

use App\Modules\Pricing\Application\Fees\ListPlaceFees;
use App\Modules\Pricing\Application\Fees\RemoveOwnFees;
use App\Modules\Pricing\Http\Requests\Admin\Fees\RemoveOwnFeesRequest;
use App\Modules\Pricing\Http\Resources\Settings\PlaceFeesResource;

/**
 * @tags Fees
 */
final class RemoveOwnFeesController
{
    /**
     * Remove the own fees of a city or store.
     *
     * Only of one kind. Then the fees of its city count, or the default. 409 SETTING_VERSION_CONFLICT. Needs permission
     * pricing.fees.edit.
     */
    public function __invoke(RemoveOwnFeesRequest $request, RemoveOwnFees $remove, ListPlaceFees $list): PlaceFeesResource
    {
        $place = $remove($request->kind(), $request->scopeType(), $request->scopeId(), $request->version(), $request->note());

        return new PlaceFeesResource($list->one($place->type, $place->id));
    }
}
