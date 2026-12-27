<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

/** Listings of one vendor, for modules that save something about them (price, stock). */
interface FindsListings
{
    /**
     * @param  list<string>  $listingIds
     * @return array<string, ListingSummary> listing id => listing; unknown ones and those of other vendors are left out
     */
    public function ofVendor(string $vendorId, array $listingIds): array;
}
