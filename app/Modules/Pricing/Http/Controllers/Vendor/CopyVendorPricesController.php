<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Vendor;

use App\Modules\Pricing\Application\VendorPrices\CopyVendorPrices;
use App\Modules\Pricing\Http\Requests\Vendor\CopyVendorPricesRequest;
use App\Modules\Pricing\Http\Resources\Vendor\ChangedListingPricesResource;

/**
 * @tags My prices
 */
final class CopyVendorPricesController
{
    /**
     * Copy prices to my other locations.
     *
     * Only where you sell the same pack size already; other places are skipped. Always 200, done has the listings there. Needs
     * permission prices.manage.
     */
    public function __invoke(CopyVendorPricesRequest $request, CopyVendorPrices $copy): ChangedListingPricesResource
    {
        return new ChangedListingPricesResource($copy($request->listingIds(), $request->locationIds(), $request->boolean('confirm_unusual')));
    }
}
