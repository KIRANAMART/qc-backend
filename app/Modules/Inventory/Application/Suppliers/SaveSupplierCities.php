<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use App\Modules\Inventory\Domain\Models\Supplier;
use App\Modules\Inventory\Domain\Models\SupplierCity;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use Illuminate\Validation\ValidationException;

/** Where a supplier delivers. Staff of a city change only their own cities; those of others stay as they are. */
final class SaveSupplierCities
{
    public function __construct(
        private readonly SuppliersInScope $suppliers,
        private readonly FindsCities $cities,
    ) {}

    /**
     * @param  list<string>  $cityIds
     * @return list<string> all cities of the supplier now
     */
    public function __invoke(Supplier $supplier, array $cityIds): array
    {
        $own = $this->suppliers->editableCities();
        $before = array_values($supplier->cities()->orderBy('city_id')->pluck('city_id')->all());
        $added = array_values(array_diff($cityIds, $before));
        if (count($this->cities->byIds($added)) !== count($added) || ($own !== null && array_diff($added, $own) !== [])) {
            throw ValidationException::withMessages(['city_ids' => 'Pick cities that you look after.']);
        }
        $after = array_values(array_unique([...$cityIds, ...($own === null ? [] : array_diff($before, $own))]));
        sort($after);
        $supplier->cities()->whereNotIn('city_id', $after)->delete();
        SupplierCity::query()->insertOrIgnore(array_map(fn (string $city): array => ['supplier_id' => $supplier->id, 'city_id' => $city], $added));

        return $after;
    }
}
