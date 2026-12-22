<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

/** Which stores have a service area and timings. Without both a store can't open and a city can't go live. */
interface FindsStoreSetup
{
    /**
     * @param  list<string>  $storeIds
     * @return array<string, StoreSetup> store id => setup; a store with nothing yet may be left out
     */
    public function forStores(array $storeIds): array;
}
