<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Prices;

use App\Modules\Pricing\Application\Prices\CopyPrices;
use App\Modules\Pricing\Http\Requests\Admin\Prices\CopyPricesRequest;
use App\Modules\Pricing\Http\Resources\ChangedPricesResource;

/**
 * @tags Prices
 */
final class CopyPricesController
{
    /**
     * Copy prices to other stores.
     *
     * From store_id to to_store_ids, up to 100 products. They are set by hand there. Always 200: failed names the ones that did
     * not work, with the same codes as "Set a price" and PRICE_NOT_SET. Needs permission pricing.price-list.edit.
     */
    public function __invoke(CopyPricesRequest $request, CopyPrices $copy): ChangedPricesResource
    {
        return new ChangedPricesResource($copy($request->storeId(), $request->packSizeIds(), $request->toStoreIds(), $request->boolean('confirm_unusual')));
    }
}
