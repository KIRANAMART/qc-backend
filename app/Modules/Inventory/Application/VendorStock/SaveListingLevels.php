<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Support\Facades\DB;

/** PUT /vendor/v1/inventory/stock/levels: all or nothing, also for vendors with stock in our dark stores. */
final class SaveListingLevels
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly FindsListings $listings,
        private readonly WriteListingLevels $write,
    ) {}

    /**
     * @param  array<string, int|null>  $levels  by listing id
     * @param  bool  $everywhere  the same pack size at all locations of the vendor
     * @return int products with the new level
     */
    public function __invoke(array $levels, bool $everywhere): int
    {
        [$shop, $by] = [$this->vendor->shop(), $this->vendor->actor()];

        return DB::transaction(function () use ($shop, $by, $levels, $everywhere): int {
            $levels = $everywhere ? $this->atAllLocations($shop, $levels) : $levels;
            $ids = array_map(strval(...), array_keys($levels));
            // Nobody takes one off the list while its level is saved.
            $this->listings->lockOfVendor($shop->id, $ids);
            $listings = $this->listings->states($shop, new ListingSearch(listingIds: $ids));
            foreach ($ids as $id) {
                $because = ($listings[$id] ?? throw VendorStockException::listingNotFound())->stoppedBecause;
                if ($because !== null) {
                    throw VendorStockException::stopped($because);
                }
            }
            ($this->write)($shop->id, $levels, $by);

            return count($levels);
        });
    }

    /**
     * @param  array<string, int|null>  $levels
     * @return array<string, int|null> also what is off sale at one location is left out, but never the product itself
     */
    private function atAllLocations(VendorShop $shop, array $levels): array
    {
        $all = $this->listings->states($shop, new ListingSearch);
        $more = $levels;
        foreach ($all as $id => $listing) {
            foreach ($levels as $chosen => $level) {
                if (! isset($levels[$id]) && ! $listing->stopped() && $listing->packSizeId === ($all[$chosen] ?? null)?->packSizeId) {
                    $more[$id] = $level;
                }
            }
        }

        return $more;
    }
}
