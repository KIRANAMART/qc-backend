<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\Listings;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\Listings\RemoveListings;
use App\Modules\Catalog\Domain\Models\VendorListing;
use Illuminate\Http\Response;

/**
 * @tags My products
 */
final class RemoveListingController
{
    /**
     * Remove one of my products.
     *
     * At this location only, with its price and stock. Old orders keep it. 409 LISTING_HAS_OPEN_ORDERS (with open_orders).
     * Needs permission listings.manage; 404 for a listing of another vendor.
     */
    public function __invoke(VendorListing $vendorListing, CurrentShop $shop, RemoveListings $remove): Response
    {
        $remove($shop->get(), [$vendorListing->id])->throwIfFailed();

        return response()->noContent();
    }
}
