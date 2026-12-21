<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Stores\Domain\Enums\CityStatus;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/stores/cities: a new city always starts as Coming soon. */
final class CreateCity
{
    public function __construct(
        private readonly UniqueCity $unique,
        private readonly CityAudit $audit,
    ) {}

    public function __invoke(CityData $data): City
    {
        return $this->unique->guard($data, null, fn (): City => DB::transaction(function () use ($data): City {
            $city = new City($data->toArray());
            $city->status = CityStatus::ComingSoon;
            $city->save();

            $this->audit->record('city.created', $city);

            return $city;
        }));
    }
}
