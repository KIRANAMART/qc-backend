<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Contracts\Listings\FindsListingPrices;
use App\Modules\Catalog\Contracts\Listings\FindsListingStock;
use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Catalog\Domain\Enums\ListingStatus;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use Illuminate\Database\Query\Builder;

final class FindOffers implements FindsOffers
{
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly ListingQuery $listings,
        private readonly FindsVendorShops $shops,
        private readonly FindsListingPrices $prices,
        private readonly FindsListingStock $stock,
    ) {}

    public function at(Serviceability $place, ?array $packSizeIds = null): array
    {
        $tree = ($this->tree)();
        $locations = array_column($place->vendorLocations, null, 'id');
        $inOurStore = $place->store === null ? [] : $this->shops->idsWithStockInDarkStores($place->store->cityId);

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
            if ($shop === null || ! $shop->active || $shop->usesOwnLocations !== ($location !== null) || ! isset($prices[$row->id])
                || $category === null || ! $shop->maySellNow($tree->groupOf($category))) {
                continue;
            }
            $offers[(string) $row->variant_id][] = new Offer(
                listingId: $row->id,
                productId: $row->product_id,
                packSizeId: $row->variant_id,
                vendorId: $shop->id,
                shopName: $shop->name,
                locationId: $location?->id,
                storeId: $location === null ? $place->store?->id : null,
                deliveryMinutes: $location === null ? $place->etaMinutes : $location->deliveryMinutes,
                openNow: $location === null ? $place->serviceable : $location->openNow,
                pricePaise: $prices[$row->id],
                stock: $stock[$row->id] ?? 0,
            );
        }

        return array_map($this->bestFirst(...), $offers);
    }

    /**
     * @param  non-empty-list<Offer>  $offers
     * @return non-empty-list<Offer>
     */
    private function bestFirst(array $offers): array
    {
        $rank = fn (Offer $offer): array => [$offer->canSellNow() ? 0 : 1, $offer->deliveryMinutes ?? PHP_INT_MAX, $offer->pricePaise, $offer->listingId];
        usort($offers, fn (Offer $a, Offer $b): int => $rank($a) <=> $rank($b));

        return $offers;
    }
}
