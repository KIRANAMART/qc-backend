<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Stores\Contracts\Stores\FindsStoreAddress;
use App\Modules\Stores\Contracts\Stores\StoreAddress;
use App\Modules\Stores\Domain\Models\DarkStore;

final class FindStoreAddress implements FindsStoreAddress
{
    public function of(string $storeId): StoreAddress
    {
        $store = DarkStore::query()->with('city')->findOrFail($storeId);

        return new StoreAddress(array_values(array_filter([
            $store->building_street, "{$store->area}, {$store->city->name} {$store->pincode}", $store->landmark === null ? null : "Near {$store->landmark}",
        ])), $store->contact_name, $store->contact_phone);
    }
}
