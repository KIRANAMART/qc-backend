<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Models\Supplier;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use Illuminate\Database\Eloquent\Builder;

/**
 * One list of suppliers for the whole company, so nobody types in one twice. Staff of cities see all of them and decide about
 * their own cities. Staff of single stores see those that deliver to the city of their stores, and only look.
 */
final class SuppliersInScope
{
    public function __construct(
        private readonly CurrentStaffScope $scope,
        private readonly StoresInScope $stores,
    ) {}

    /** @return Builder<Supplier> */
    public function query(): Builder
    {
        $query = Supplier::query();
        if (! $this->scope->coversAllCities()) {
            // Staff of single stores have no cities of their own: those of their stores.
            $cities = $this->scope->cityIds() ?: array_unique(array_map(fn (DarkStoreSummary $store): string => $store->cityId, array_values($this->stores->all())));
            $query->whereHas('cities', fn (Builder $city) => $city->whereIn('city_id', $cities));
        }

        return $query;
    }

    public function one(string $id): Supplier
    {
        return $this->query()->findOrFail($id);
    }

    /** @return list<string>|null cities whose suppliers the staff member keeps, null = all */
    public function editableCities(): ?array
    {
        $cities = $this->scope->cityIds();
        if ($cities === []) {
            throw PurchaseException::needsCityScope();
        }

        return $cities;
    }
}
