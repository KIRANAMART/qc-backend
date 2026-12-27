<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Listings;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\Listings\DescribeListings;
use App\Modules\Catalog\Application\Listings\ResumeListings;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Catalog\Http\Resources\Vendor\ListingResource;

/**
 * @tags My products
 */
final class ResumeListingController
{
    /**
     * Put a paused product back on sale.
     *
     * Safe to send again. 409 LISTING_STOPPED (with stopped_because) while we keep it off sale. Needs permission
     * listings.manage; 404 for a listing of another vendor.
     */
    public function __invoke(VendorListing $vendorListing, CurrentShop $shop, ResumeListings $resume, DescribeListings $describe): ListingResource
    {
        $vendor = $shop->get();
        $resume($vendor, [$vendorListing->id])->throwIfFailed();

        return new ListingResource($describe->one($vendor, $vendorListing->id));
    }
}
