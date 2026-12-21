<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Stores\Application\Stores\FindsStoreSetup;
use App\Modules\Stores\Application\Stores\StoreSetup;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Models\DarkStore;

/** Store numbers per city from the dark stores. Ready = open, with a service area and timings. */
final class CountDarkStores implements CountsCityStores
{
    public function __construct(private readonly FindsStoreSetup $setup) {}

    public function forCities(array $cityIds): array
    {
        if ($cityIds === []) {
            return [];
        }

        $stores = DarkStore::query()->whereIn('city_id', $cityIds)->get(['id', 'city_id', 'status']);
        $open = $stores->where('status', StoreStatus::Open);
        $setup = $this->setup->forStores(array_values($open->map(fn (DarkStore $store): string => $store->id)->all()));

        $counts = [];
        foreach ($stores->groupBy('city_id') as $cityId => $ofCity) {
            $openHere = $ofCity->where('status', StoreStatus::Open);
            $counts[(string) $cityId] = new CityStoreCounts(
                total: $ofCity->count(),
                open: $openHere->count(),
                ready: $openHere->filter(fn (DarkStore $store): bool => ($setup[$store->id] ?? new StoreSetup)->complete())->count(),
            );
        }

        return $counts;
    }
}
