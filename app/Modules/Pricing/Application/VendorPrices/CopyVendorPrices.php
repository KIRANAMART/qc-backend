<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Domain\Models\VendorPrice;

/** POST /vendor/v1/pricing/prices/copy: the same prices at other locations of the vendor that sell the same pack sizes already. */
final class CopyVendorPrices
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly FindsListings $listings,
        private readonly SaveVendorPrices $save,
    ) {}

    /**
     * @param  list<string>  $listingIds
     * @param  list<string>  $locationIds
     */
    public function __invoke(array $listingIds, array $locationIds, bool $confirmUnusual): ChangedListingPrices
    {
        $shop = $this->vendor->shop();
        $from = $this->listings->ofVendor($shop->id, $listingIds);
        $prices = VendorPrice::query()->whereIn('listing_id', array_keys($from))->pluck('price_paise', 'listing_id');
        $wanted = $missing = [];
        foreach ($listingIds as $id) {
            $listing = $from[$id] ?? null;
            $price = $prices->get($id);
            if ($listing === null || $price === null) {
                $missing[$id] = $listing === null ? PricingException::listingNotFound() : PricingException::withoutPrice();

                continue;
            }
            foreach ($locationIds as $locationId) {
                if ($locationId !== $listing->locationId) {
                    foreach ($this->listings->search($shop, new ListingSearch(locationId: $locationId, packSizeId: $listing->packSizeId)) as $other) {
                        $wanted[$other] = ['price' => (int) $price, 'version' => null];
                    }
                }
            }
        }
        $result = ($this->save)($wanted, $confirmUnusual);
        foreach ($missing as $id => $problem) {
            $result->failed($id, $problem);
        }

        return $result;
    }
}
