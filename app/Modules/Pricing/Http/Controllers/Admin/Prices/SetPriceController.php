<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Prices;

use App\Modules\Pricing\Application\Prices\SetPrice;
use App\Modules\Pricing\Application\Prices\ShowPackSizePrices;
use App\Modules\Pricing\Http\Requests\Admin\Prices\SetPriceRequest;
use App\Modules\Pricing\Http\Resources\PackSizePricesResource;

/**
 * @tags Prices
 */
final class SetPriceController
{
    /**
     * Set a price.
     *
     * By hand, in one store or several, all or nothing. It stays until somebody goes back to the rule. 409: PRICE_ABOVE_MRP,
     * PRICE_BELOW_LIMIT (brand), PRICE_MRP_ONLY, PRICE_WITHOUT_MRP, PRICE_VERSION_CONFLICT, and PRICE_NEEDS_CONFIRMATION when it
     * moves by more than 50% without confirm_unusual. Below the buying cost is allowed. Needs permission pricing.price-list.edit.
     */
    public function __invoke(string $pack_size, SetPriceRequest $request, SetPrice $set, ShowPackSizePrices $show): PackSizePricesResource
    {
        $set(strtolower($pack_size), $request->typed());

        return new PackSizePricesResource($show(strtolower($pack_size)));
    }
}
