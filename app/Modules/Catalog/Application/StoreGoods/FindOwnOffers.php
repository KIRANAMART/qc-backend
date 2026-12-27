<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\StoreGoods;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Products\PackSizesOnSale;
use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Catalog\Contracts\StoreGoods\FindsStorePrices;
use App\Modules\Catalog\Contracts\StoreGoods\FindsStoreStock;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use Illuminate\Database\Query\Builder;

/** What we sell ourselves at a place, from the dark store that delivers there. */
final class FindOwnOffers
{
    public function __construct(
        private readonly PackSizesOnSale $onSale,
        private readonly FindsStoreStock $stock,
        private readonly FindsStorePrices $prices,
    ) {}

    /**
     * @param  list<string>|null  $packSizeIds  null = all
     * @return list<Offer>
     */
    public function at(Serviceability $place, CategoryTree $tree, ?array $packSizeIds): array
    {
        $store = $place->store;
        if ($store === null) {
            return [];
        }

        $productOf = $this->onSale->in($tree->visibleIds())
            ->when($packSizeIds !== null, fn (Builder $query) => $query->whereIn('v.id', $packSizeIds ?? []))
            ->pluck('v.product_id', 'v.id')->all();
        $stock = $this->stock->of($store->id, array_keys($productOf));
        $prices = $this->prices->of($store->id, array_keys($stock));

        $offers = [];
        foreach ($prices as $packSizeId => $price) {
            if (! isset($productOf[$packSizeId], $stock[$packSizeId])) {
                continue;
            }
            $offers[] = new Offer(
                listingId: null,
                productId: $productOf[$packSizeId],
                packSizeId: $packSizeId,
                vendorId: null,
                sellerName: $store->name,
                locationId: null,
                storeId: $store->id,
                deliveryMinutes: $place->etaMinutes,
                openNow: $place->serviceable,
                pricePaise: $price,
                stock: $stock[$packSizeId],
            );
        }

        return $offers;
    }
}
