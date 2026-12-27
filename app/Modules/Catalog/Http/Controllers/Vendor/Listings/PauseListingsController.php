<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Listings;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\Listings\PauseListings;
use App\Modules\Catalog\Http\Requests\Vendor\Listings\ListingIdsRequest;
use App\Modules\Catalog\Http\Resources\Vendor\ChangedListingsResource;

/**
 * @tags My products
 */
final class PauseListingsController
{
    /**
     * Pause several products.
     *
     * Up to 100 at once. Always 200: failed names the ones that could not be changed. Needs permission listings.manage.
     */
    public function __invoke(ListingIdsRequest $request, CurrentShop $shop, PauseListings $pause): ChangedListingsResource
    {
        return new ChangedListingsResource($pause($shop->get(), $request->listingIds()));
    }
}
