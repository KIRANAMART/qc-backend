<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

use App\Modules\Partners\Contracts\VendorShop;

/** Vendor listings, for modules that save something about them (price, stock). */
interface FindsListings
{
    /**
     * @param  list<string>  $listingIds
     * @return array<string, ListingSummary> listing id => listing; unknown ones and those of other vendors are left out
     */
    public function ofVendor(string $vendorId, array $listingIds): array;

    /**
     * The same, and nobody can remove them until your transaction ends. Always lock listings before anything of your own.
     *
     * @param  list<string>  $listingIds
     * @return array<string, ListingSummary>
     */
    public function lockOfVendor(string $vendorId, array $listingIds): array;

    /**
     * Listings of all vendors with these pack sizes.
     *
     * @param  list<string>  $packSizeIds
     * @return array<string, ListingSummary>
     */
    public function ofPackSizes(array $packSizeIds): array;

    /** @return list<string> ids of what the vendor sells the way it delivers now, A to Z and then in the order of the sizes */
    public function search(VendorShop $shop, ListingSearch $search): array;

    /**
     * The same listings in the same order, with whether they can be sold (KAN-502).
     *
     * @return array<string, ListingState> listing id => listing
     */
    public function states(VendorShop $shop, ListingSearch $search): array;
}
