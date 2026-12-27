<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Vendor;

use App\Modules\Pricing\Application\VendorPrices\ShowListingHistory;
use App\Modules\Pricing\Http\Requests\PageRequest;
use App\Modules\Pricing\Http\Resources\Vendor\OwnPriceChangeResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags My prices
 */
final class ListingHistoryController
{
    /**
     * Show the history of a price.
     *
     * Newest first; go on with meta.next_cursor. meta.lowest_30_days_paise is the lowest price of the last 30 days. 404 for a
     * product of another vendor. Needs permission prices.view.
     */
    public function __invoke(string $listing, PageRequest $request, ShowListingHistory $show): AnonymousResourceCollection
    {
        $history = $show(strtolower($listing), $request->perPage());

        return OwnPriceChangeResource::collection($history['changes'])->additional(['meta' => ['lowest_30_days_paise' => $history['lowest']]]);
    }
}
