<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Stores\Domain\Models\ServiceArea;
use App\Modules\Stores\Domain\Models\StoreTimings;

/** Setup steps from what is saved: a service area row and an opening hours row (KAN-261). */
final class FindSavedStoreSetup implements FindsStoreSetup
{
    public function forStores(array $storeIds): array
    {
        if ($storeIds === []) {
            return [];
        }

        $areas = array_flip(ServiceArea::query()->whereKey($storeIds)->pluck('store_id')->all());
        $timings = array_flip(StoreTimings::query()->whereKey($storeIds)->pluck('store_id')->all());

        $setup = [];
        foreach ($storeIds as $id) {
            $setup[$id] = new StoreSetup(serviceArea: isset($areas[$id]), timings: isset($timings[$id]));
        }

        return $setup;
    }
}
