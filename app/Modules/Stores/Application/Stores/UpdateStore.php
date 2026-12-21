<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use Illuminate\Support\Facades\DB;

/**
 * PATCH /admin/v1/stores/{id}: every field of the edit form. City and code never change; open and close
 * have their own actions. The version must be the one the editor loaded, else someone else saved meanwhile.
 */
final class UpdateStore
{
    public function __construct(
        private readonly StoreRules $rules,
        private readonly StoreAudit $audit,
    ) {}

    public function __invoke(DarkStore $store, StoreData $data, int $version): DarkStore
    {
        return DB::transaction(function () use ($store, $data, $version): DarkStore {
            // City first, then store: names are checked one save at a time per city.
            $city = City::query()->lockForUpdate()->findOrFail($store->city_id);
            $store = DarkStore::query()->lockForUpdate()->findOrFail($store->id);

            if ($store->version !== $version) {
                throw StoreException::changedByOthers();
            }

            $this->rules->check($city, $data, $store);

            $before = StoreAudit::snapshot($store);
            $store->fill($data->toArray());

            if (StoreAudit::snapshot($store) === $before) {
                return $store;
            }

            $store->version++;
            $store->save();
            $this->audit->record('store.updated', $store, $before);

            return $store;
        });
    }
}
