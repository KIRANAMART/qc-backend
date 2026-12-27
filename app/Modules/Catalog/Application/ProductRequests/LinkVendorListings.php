<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Application\Listings\SaveListings;
use App\Modules\Catalog\Application\Listings\VendorTransaction;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;

/**
 * One listing per pack size and location of an approved request. A location the vendor removed since is left out. The
 * limit of listings does not count here: staff decided, and the vendor can remove some later.
 */
final class LinkVendorListings
{
    public function __construct(
        private readonly FindsVendorShops $shops,
        private readonly VendorTransaction $vendor,
        private readonly SaveListings $save,
    ) {}

    /** @param  list<string>  $variantIds */
    public function __invoke(VendorProductRequest $request, VendorShop $shop, array $variantIds): void
    {
        $this->vendor->lock($shop->id);
        $locations = $shop->usesOwnLocations
            ? array_values(array_intersect($request->location_ids, $this->shops->locationIds($shop->id)))
            : [null];

        $wanted = [];
        foreach ($variantIds as $variantId) {
            foreach ($locations as $locationId) {
                $wanted[] = ['variant_id' => $variantId, 'location_id' => $locationId];
            }
        }

        ($this->save)($shop->id, $wanted, $request->sent_by_id, $request->sent_by_name, $request->id);
    }
}
