<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Listings;

use App\Modules\Catalog\Application\Listings\CopyListings;
use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Http\Requests\Vendor\Listings\CopyListingsRequest;
use App\Modules\Catalog\Http\Resources\Vendor\CopiedListingsResource;

/**
 * @tags My products
 */
final class CopyListingsController
{
    /**
     * Sell the same products at other locations.
     *
     * Up to 100 at once. Price and stock are not copied here. Safe to send again. 409 LISTING_LIMIT_REACHED, or
     * LISTING_WITHOUT_LOCATION when your stock is in our dark stores. Needs permission listings.manage.
     */
    public function __invoke(CopyListingsRequest $request, CurrentShop $shop, CopyListings $copy): CopiedListingsResource
    {
        return new CopiedListingsResource($copy($shop->get(), $request->listingIds(), $request->locationIds()));
    }
}
