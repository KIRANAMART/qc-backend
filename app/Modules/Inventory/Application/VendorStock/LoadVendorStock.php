<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Inventory\Domain\Models\ListingLevel;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Eloquent\Builder;

/** What a vendor sells with the numbers of now, counted or not. */
final class LoadVendorStock
{
    public function __construct(private readonly FindsListings $listings) {}

    /**
     * @param  string|null  $storeId  only the pieces in this dark store
     * @return array<string, ListingStock> listing id => stock, A to Z and then in the order of the sizes
     */
    public function __invoke(VendorShop $shop, ListingSearch $search, ?string $storeId = null): array
    {
        $listings = $this->listings->states($shop, $search);
        $items = StockItem::query()->where('vendor_id', $shop->id)->whereNotNull('listing_id')->whereNull('location_id', not: $shop->usesOwnLocations)
            ->when($search->locationId !== null, fn (Builder $query) => $query->where('location_id', $search->locationId))
            ->when($search->listingIds !== null, fn (Builder $query) => $query->whereIn('listing_id', $search->listingIds))
            ->when($storeId !== null, fn (Builder $query) => $query->where('store_id', $storeId))
            ->orderBy('id')->get()->groupBy('listing_id');
        $levels = ListingLevel::query()->where('vendor_id', $shop->id)->get()->keyBy('listing_id');

        $stock = [];
        foreach ($listings as $id => $listing) {
            $stock[$id] = new ListingStock($listing, array_values($items->get($id)?->all() ?? []), $levels->get($id));
        }

        return $stock;
    }
}
