<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\StoreGoods;

/**
 * What we sell ourselves from a dark store. The Inventory module binds the real one (KAN-500); without it our
 * stores have nothing (NoStoreStockYet). Stock that vendors keep in our stores is not in it, see Listings\FindsListingStock.
 */
interface FindsStoreStock
{
    /**
     * @param  list<string>  $packSizeIds
     * @return array<string, int> pack size id => pieces that can be sold now, 0 = sold out; what the store doesn't carry is left out
     */
    public function of(string $storeId, array $packSizeIds): array;
}
