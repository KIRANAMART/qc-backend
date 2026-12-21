<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Stores\Domain\Enums\CityStatus;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Support\Facades\DB;

/**
 * PATCH /admin/v1/stores/cities/{id}: fields and status together, as the one edit form sends them.
 *   - the version must be the one the editor loaded, else someone else changed the city meanwhile
 *   - going live needs a store that is ready; switching back to Coming soon is always allowed
 *   - the code is locked once a store uses it
 */
final class UpdateCity
{
    public function __construct(
        private readonly UniqueCity $unique,
        private readonly CountsCityStores $stores,
        private readonly CityAudit $audit,
    ) {}

    public function __invoke(City $city, CityData $data, CityStatus $status, int $version): City
    {
        return $this->unique->guard($data, $city->id, fn (): City => DB::transaction(function () use ($city, $data, $status, $version): City {
            // Row lock: a second save waits here, then sees the new version.
            $city = City::query()->lockForUpdate()->findOrFail($city->id);

            if ($city->version !== $version) {
                throw CityException::changedByOthers();
            }

            $before = CityAudit::snapshot($city);
            $city->fill([...$data->toArray(), 'status' => $status]);

            if (CityAudit::snapshot($city) === $before) {
                return $city;
            }

            $this->checkStoreRules($city);
            $city->version++;
            $city->save();
            $this->audit->record('city.updated', $city, $before);

            return $city;
        }));
    }

    private function checkStoreRules(City $city): void
    {
        $goesLive = $city->status === CityStatus::Live && $city->getOriginal('status') !== CityStatus::Live;
        $codeChanges = $city->isDirty('code');

        if (! $goesLive && ! $codeChanges) {
            return;
        }

        $counts = $this->stores->forCities([$city->id])[$city->id] ?? new CityStoreCounts;

        if ($codeChanges && $counts->total > 0) {
            throw CityException::codeLocked();
        }

        if ($goesLive && $counts->ready === 0) {
            throw CityException::notReady($city->name);
        }
    }
}
