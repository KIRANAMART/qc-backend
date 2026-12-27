<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Listings;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\Listings\DescribeListings;
use App\Modules\Catalog\Application\Listings\PauseListings;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Catalog\Http\Resources\Vendor\ListingResource;

/**
 * @tags My products
 */
final class PauseListingController
{
    /**
     * Pause one of my products.
     *
     * Customers stop seeing it from you at once; orders that are placed go on. Safe to send again. Needs permission
     * listings.manage; 404 for a listing of another vendor.
     */
    public function __invoke(VendorListing $vendorListing, CurrentShop $shop, PauseListings $pause, DescribeListings $describe): ListingResource
    {
        $vendor = $shop->get();
        $pause($vendor, [$vendorListing->id])->throwIfFailed();

        return new ListingResource($describe->one($vendor, $vendorListing->id));
    }
}
