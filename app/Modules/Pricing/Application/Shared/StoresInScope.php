<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Shared;

use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** The dark stores the signed-in staff member may work with. A store outside is a 404, like one that does not exist. */
final class StoresInScope
{
    public function __construct(
        private readonly FindsDarkStores $stores,
        private readonly CurrentStaffScope $scope,
    ) {}

    /** @return array<string, DarkStoreSummary> store id => store, by code */
    public function all(): array
    {
        $stores = $this->stores->all();
        if ($this->scope->coversAllCities()) {
            return $stores;
        }
        [$cities, $only] = [$this->scope->cityIds() ?? [], $this->scope->storeIds()];

        return array_filter($stores, fn (DarkStoreSummary $store): bool => $only === null ? in_array($store->cityId, $cities, true) : in_array($store->id, $only, true));
    }

    public function one(string $id): DarkStoreSummary
    {
        return $this->all()[strtolower($id)] ?? throw new ModelNotFoundException;
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, DarkStoreSummary>
     */
    public function some(array $ids): array
    {
        $all = $this->all();
        $found = [];
        foreach ($ids as $id) {
            $found[$id] = $all[$id] ?? throw new ModelNotFoundException;
        }

        return $found;
    }
}
