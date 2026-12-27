<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Stores\Contracts\Cities\CitySummary;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;

/** Finds the cities and stores of coupons, for their names and to check what staff picked. */
final class CouponPlaceNames
{
    public function __construct(
        private readonly FindsCities $cities,
        private readonly FindsDarkStores $stores,
    ) {}

    /** @return array<string, array{id: string, name: string, code: string, city_id: string}> id => place; unknown ids are left out */
    public function of(RuleScope $scope, string ...$ids): array
    {
        return array_intersect_key(match ($scope) {
            RuleScope::All => [],
            RuleScope::City => array_map(fn (CitySummary $city): array => ['id' => $city->id, 'name' => $city->name, 'code' => $city->code, 'city_id' => $city->id], $this->cities->all()),
            RuleScope::Store => array_map(fn (DarkStoreSummary $store): array => ['id' => $store->id, 'name' => $store->name, 'code' => $store->code, 'city_id' => $store->cityId], $this->stores->all()),
        }, array_flip($ids));
    }
}
