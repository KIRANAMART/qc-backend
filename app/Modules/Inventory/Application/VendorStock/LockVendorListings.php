<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Catalog\Contracts\Listings\ListingState;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Support\Str;
use LogicException;

/** Always the listings first and then the stock items, each in the order of their ids. A vendor that takes a product off its list waits. */
final class LockVendorListings
{
    public function __construct(private readonly FindsListings $listings) {}

    /**
     * Inside a transaction. Makes the stock items that are missing.
     *
     * @param  list<string>  $listingIds
     * @return array<string, LockedListing> listing id => listing; unknown ones and those of other vendors are left out
     */
    public function __invoke(VendorShop $shop, array $listingIds): array
    {
        if (! $shop->usesOwnLocations) {
            throw new LogicException('Our staff count what is in our dark stores.');
        }
        $this->listings->lockOfVendor($shop->id, $listingIds);
        $listings = $this->listings->states($shop, new ListingSearch(listingIds: $listingIds));
        $now = now();
        StockItem::query()->insertOrIgnore(array_values(array_map(fn (ListingState $listing): array => [
            'id' => strtolower((string) Str::ulid()), 'location_id' => $listing->locationId, 'city_id' => $shop->cityId, 'vendor_id' => $shop->id, 'listing_id' => $listing->id,
            'pack_size_id' => $listing->packSizeId, 'product_id' => $listing->productId, 'created_at' => $now, 'updated_at' => $now,
        ], $listings)));
        $items = StockItem::query()->whereNotNull('location_id')->whereIn('listing_id', array_keys($listings))->orderBy('id')->lockForUpdate()->get()->keyBy('listing_id');

        return array_map(fn (ListingState $listing): LockedListing => new LockedListing($listing, $items[$listing->id]), $listings);
    }

    public function one(VendorShop $shop, string $listingId): LockedListing
    {
        return ($this($shop, [$listingId])[$listingId] ?? throw VendorStockException::listingNotFound())->mustNotBeStopped();
    }
}
