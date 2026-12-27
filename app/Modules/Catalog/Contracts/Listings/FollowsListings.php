<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

/**
 * Told in the same transaction when vendor listings are added or removed, so nothing is left of a removed one. Tag the
 * class with this interface in the service provider.
 */
interface FollowsListings
{
    /** @param  list<string>  $listingIds */
    public function listingsAdded(string $vendorId, array $listingIds): void;

    /** @param  list<string>  $listingIds */
    public function listingsRemoved(string $vendorId, array $listingIds): void;
}
