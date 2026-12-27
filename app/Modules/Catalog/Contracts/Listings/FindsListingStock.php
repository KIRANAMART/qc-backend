<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

/**
 * How many pieces of a vendor listing can be sold now. The Inventory module binds the real one (KAN-84); until then
 * nothing was counted (NoListingStockYet). Whoever saves the first count also calls MarksListingsReady::stockCounted().
 */
interface FindsListingStock
{
    /**
     * @param  list<string>  $listingIds
     * @param  string|null  $storeId  for vendors that keep stock in our dark stores: only this store; null = all together
     * @return array<string, int> listing id => pieces, 0 = sold out; never counted is left out
     */
    public function of(array $listingIds, ?string $storeId = null): array;
}
