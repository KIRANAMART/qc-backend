<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Prices;

use App\Modules\Pricing\Application\Prices\SellNewPacksOnly;
use App\Modules\Pricing\Application\Prices\ShowPackSizePrices;
use App\Modules\Pricing\Http\Requests\Admin\Prices\SellNewPacksOnlyRequest;
use App\Modules\Pricing\Http\Resources\PackSizePricesResource;

/**
 * @tags Prices
 */
final class SellNewPacksOnlyController
{
    /**
     * Only new packs are left.
     *
     * After the MRP went up, prices stay below the old MRP, because old packs may not be sold for more. This ends it in the given
     * stores: prices of rules and "MRP only" brands move up now, prices by hand stay. Needs permission pricing.price-list.edit.
     */
    public function __invoke(string $pack_size, SellNewPacksOnlyRequest $request, SellNewPacksOnly $sell, ShowPackSizePrices $show): PackSizePricesResource
    {
        $sell(strtolower($pack_size), $request->storeIds());

        return new PackSizePricesResource($show(strtolower($pack_size)));
    }
}
