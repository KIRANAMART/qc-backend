<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;

/**
 * One listing per pack size and location of the request. A location the vendor removed since is left out, a listing
 * that exists is skipped. Nothing is on sale yet: the vendor still sets price and stock.
 */
final class LinkVendorListings
{
    public function __construct(private readonly FindsVendorShops $shops) {}

    /**
     * @param  list<string>  $variantIds
     * @return int new listings
     */
    public function __invoke(VendorProductRequest $request, VendorShop $shop, array $variantIds): int
    {
        $locations = $shop->usesOwnLocations
            ? array_values(array_intersect($request->location_ids, $this->shops->locationIds($shop->id)))
            : [null];

        $rows = [];
        foreach (array_unique($variantIds) as $variantId) {
            foreach ($locations as $locationId) {
                $rows[] = [
                    'id' => (new VendorListing)->newUniqueId(),
                    'vendor_id' => $shop->id,
                    'location_id' => $locationId,
                    'variant_id' => $variantId,
                    'product_request_id' => $request->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        return VendorListing::query()->insertOrIgnore($rows);
    }
}
