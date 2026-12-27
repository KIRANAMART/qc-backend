<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\FollowsListings;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\VendorPrice;

/** A new listing of an "MRP only" brand has its price at once. A removed one never comes back with the same id, so its price goes too; the history stays. */
final class FollowListings implements FollowsListings
{
    public function __construct(
        private readonly FindsListings $listings,
        private readonly SyncVendorPrices $sync,
    ) {}

    public function listingsAdded(string $vendorId, array $listingIds): void
    {
        $this->sync->listings($this->listings->ofVendor($vendorId, $listingIds), new Author(PriceSource::Mrp));
    }

    public function listingsRemoved(string $vendorId, array $listingIds): void
    {
        VendorPrice::query()->whereIn('listing_id', $listingIds)->delete();
    }
}
