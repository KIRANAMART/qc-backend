<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

/**
 * Which stores have a service area and timings. Both arrive with KAN-261; until it binds a real
 * implementation, NoStoreSetupYet is used and no store can open.
 */
interface FindsStoreSetup
{
    /**
     * @param  list<string>  $storeIds
     * @return array<string, StoreSetup> store id => setup; a store with nothing yet may be left out
     */
    public function forStores(array $storeIds): array;
}
