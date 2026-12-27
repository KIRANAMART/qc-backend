<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Listings;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\Listings\ResumeListings;
use App\Modules\Catalog\Http\Requests\Vendor\Listings\ListingIdsRequest;
use App\Modules\Catalog\Http\Resources\Vendor\ChangedListingsResource;

/**
 * @tags My products
 */
final class ResumeListingsController
{
    /**
     * Put several products back on sale.
     *
     * Up to 100 at once. Always 200: failed names the ones we keep off sale. Needs permission listings.manage.
     */
    public function __invoke(ListingIdsRequest $request, CurrentShop $shop, ResumeListings $resume): ChangedListingsResource
    {
        return new ChangedListingsResource($resume($shop->get(), $request->listingIds()));
    }
}
