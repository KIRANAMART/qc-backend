<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Vendor;

use App\Modules\Pricing\Application\VendorPrices\SaveVendorPrices;
use App\Modules\Pricing\Http\Requests\Vendor\SaveVendorPricesRequest;
use App\Modules\Pricing\Http\Resources\Vendor\ChangedListingPricesResource;

/**
 * @tags My prices
 */
final class SaveVendorPricesController
{
    /**
     * Save my prices.
     *
     * Up to 100 at once. Always 200: failed names the ones that were not saved, with PRICE_ABOVE_MRP, PRICE_BELOW_LIMIT,
     * PRICE_MRP_ONLY, PRICE_VERSION_CONFLICT, LISTING_NOT_FOUND, or PRICE_NEEDS_CONFIRMATION when a price moves by more than 50%
     * without confirm_unusual. Needs permission prices.manage.
     */
    public function __invoke(SaveVendorPricesRequest $request, SaveVendorPrices $save): ChangedListingPricesResource
    {
        return new ChangedListingPricesResource($save($request->prices(), $request->boolean('confirm_unusual')));
    }
}
