<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;
use App\Modules\Stores\Domain\Models\DarkStore;

final class FindDarkStores implements FindsDarkStores
{
    public function all(): array
    {
        return DarkStore::query()->with('city')->orderBy('code')->get()->mapWithKeys(fn (DarkStore $store): array => [$store->id => new DarkStoreSummary(
            id: $store->id,
            code: $store->code,
            name: $store->name,
            cityId: $store->city_id,
            cityCode: $store->city->code,
            cityName: $store->city->name,
            type: $store->type->value,
        )])->all();
    }
}
