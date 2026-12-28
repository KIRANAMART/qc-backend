<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\StoreGoods;

/**
 * The shop keeps for a minute what is sold at a place, with its prices, to sort, filter and count. Pricing says here that
 * prices changed (KAN-449), inside the transaction that saves them, so customers see them at once. Inventory can do the
 * same when something is sold out or back (KAN-84).
 */
interface ClearsShopLists
{
    /**
     * After the commit. A change that is rolled back clears nothing.
     *
     * @param  list<string>  $storeIds  our own goods in these stores
     * @param  list<string>  $vendorLocationIds  goods in these shops of vendors
     * @param  list<string>  $cityIds  goods of vendors that keep them in our stores of these cities
     */
    public function clearAfterCommit(array $storeIds, array $vendorLocationIds = [], array $cityIds = []): void;
}
