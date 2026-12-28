<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Contracts\Listings\FindsListingPrices;
use App\Modules\Catalog\Contracts\Listings\FindsListingStock;
use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Catalog\Domain\Enums\ListingStatus;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use Illuminate\Database\Query\Builder;

/** What vendors sell at a place, from their own shops and from our store. */
final class FindVendorOffers
{
    public function __construct(
        private readonly ListingQuery $listings,
        private readonly FindsVendorShops $shops,
        private readonly FindsListingPrices $prices,
        private readonly FindsListingStock $stock,
    ) {}

    /**
     * @param  list<string>|null  $packSizeIds  null = all
     * @return list<Offer>
     */
    public function at(Serviceability $place, CategoryTree $tree, ?array $packSizeIds): array
    {
        $locations = array_column($place->vendorLocations, null, 'id');
        $inOurStore = $place->store === null ? [] : $this->shops->idsWithStockInDarkStores($place->store->cityId);
        if ($locations === [] && $inOurStore === []) {
            return [];
        }

        $rows = $this->listings->ofAll($tree)
            ->where('status', ListingStatus::Live->value)
            ->where(fn (Builder $any) => $any
                ->whereIn('location_id', array_keys($locations))
                ->orWhere(fn (Builder $store) => $store->whereNull('location_id')->whereIn('vendor_id', $inOurStore)))
            ->when($packSizeIds !== null, fn (Builder $query) => $query->whereIn('variant_id', $packSizeIds ?? []))
            ->get(['id', 'vendor_id', 'location_id', 'variant_id', 'product_id', 'category_id']);

        $shops = $this->shops->byIds(array_values($rows->pluck('vendor_id')->unique()->all()));
        $prices = $this->prices->of(array_values($rows->pluck('id')->all()));
        $stock = [
            ...$this->stock->of(array_values($rows->whereNotNull('location_id')->pluck('id')->all())),
            ...$this->stock->of(array_values($rows->whereNull('location_id')->pluck('id')->all()), $place->store?->id),
        ];

        $offers = [];
        foreach ($rows as $row) {
            $shop = $shops[$row->vendor_id] ?? null;
            $location = $row->location_id === null ? null : $locations[$row->location_id];
            $category = $tree->find($row->category_id);
            // In our stores a vendor's goods are only for sale where they are, like our own.
            $elsewhere = $location === null && ! isset($stock[$row->id]);
            if ($elsewhere || $shop === null || ! $shop->active || $shop->usesOwnLocations !== ($location !== null) || ! isset($prices[$row->id])
                || $category === null || ! $shop->maySellNow($tree->groupOf($category))) {
                continue;
            }
            $offers[] = new Offer(
                listingId: $row->id,
                productId: $row->product_id,
                packSizeId: $row->variant_id,
                vendorId: $shop->id,
                sellerName: $shop->name,
                locationId: $location?->id,
                storeId: $location === null ? $place->store?->id : null,
                deliveryMinutes: $location === null ? $place->etaMinutes : $location->deliveryMinutes,
                openNow: $location === null ? $place->serviceable : $location->openNow,
                pricePaise: $prices[$row->id],
                stock: $stock[$row->id] ?? 0,
            );
        }

        return $offers;
    }
}
