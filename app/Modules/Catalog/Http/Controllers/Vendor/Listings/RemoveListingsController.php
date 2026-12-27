<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Listings;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\Listings\RemoveListings;
use App\Modules\Catalog\Http\Requests\Vendor\Listings\ListingIdsRequest;
use App\Modules\Catalog\Http\Resources\Vendor\ChangedListingsResource;

/**
 * @tags My products
 */
final class RemoveListingsController
{
    /**
     * Remove several products.
     *
     * Up to 100 at once. Always 200: failed names the ones with open orders. Needs permission listings.manage.
     */
    public function __invoke(ListingIdsRequest $request, CurrentShop $shop, RemoveListings $remove): ChangedListingsResource
    {
        return new ChangedListingsResource($remove($shop->get(), $request->listingIds()));
    }
}
