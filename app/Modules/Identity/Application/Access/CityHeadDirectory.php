<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Contracts\FindsCityHeads;
use App\Modules\Identity\Domain\Enums\ScopeLevel;
use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Database\Eloquent\Builder;

final class CityHeadDirectory implements FindsCityHeads
{
    public function forCities(array $cityIds): array
    {
        if ($cityIds === []) {
            return [];
        }

        // City heads are few (about one per city), so matching the ids in PHP is cheaper than a jsonb join.
        $heads = StaffUser::query()
            ->where('status', StaffStatus::Active)
            ->where('scope_level', ScopeLevel::City)
            ->whereHas('roles', fn (Builder $query) => $query->where('code', SystemRoles::CITY_HEAD))
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'scope_city_ids']);

        $byCity = [];
        foreach ($heads as $head) {
            foreach (array_intersect($head->scope_city_ids, $cityIds) as $cityId) {
                $byCity[$cityId][] = ['id' => $head->id, 'name' => $head->name];
            }
        }

        return $byCity;
    }
}
