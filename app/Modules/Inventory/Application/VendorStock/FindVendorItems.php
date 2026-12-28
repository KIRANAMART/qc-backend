<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Inventory\Domain\Models\StockItem;
use Illuminate\Database\Eloquent\Builder;

/** The stock items behind one product of the signed-in vendor. A product of another vendor is a 404. */
final class FindVendorItems
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly FindsListings $listings,
    ) {}

    /** @return list<StockItem> none before the first count */
    public function __invoke(string $listingId, ?string $storeId = null): array
    {
        $shop = $this->vendor->shop();
        if ($this->listings->states($shop, new ListingSearch(listingIds: [$listingId])) === []) {
            throw VendorStockException::listingNotFound();
        }

        return array_values(StockItem::query()->where('vendor_id', $shop->id)->where('listing_id', $listingId)->whereNull('location_id', not: $shop->usesOwnLocations)
            ->when($storeId !== null, fn (Builder $query) => $query->where('store_id', $storeId))->orderBy('id')->get()->all());
    }
}
