<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Listings;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\Listings\DescribeListings;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Catalog\Http\Resources\Vendor\ListingResource;

/**
 * @tags My products
 */
final class ShowListingController
{
    /**
     * Show one of my products.
     *
     * Needs permission listings.view; 404 for a listing of another vendor.
     */
    public function __invoke(VendorListing $vendorListing, CurrentShop $shop, DescribeListings $describe): ListingResource
    {
        return new ListingResource($describe->one($shop->get(), $vendorListing->id));
    }
}
