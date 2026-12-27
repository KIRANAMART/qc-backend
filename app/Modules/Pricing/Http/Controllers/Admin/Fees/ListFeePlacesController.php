<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Fees;

use App\Modules\Pricing\Application\Fees\ListPlaceFees;
use App\Modules\Pricing\Http\Resources\Settings\PlaceFeesResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Fees
 */
final class ListFeePlacesController
{
    /**
     * List places with their fees.
     *
     * All cities first, then each city A to Z with its stores by code. "own" says where a city or store differs. Staff see only their
     * cities and stores. Needs permission pricing.fees.view.
     */
    public function __invoke(ListPlaceFees $list): AnonymousResourceCollection
    {
        return PlaceFeesResource::collection($list());
    }
}
