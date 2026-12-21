<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/** Who runs a city: active staff users with the role "City head" and that city in their scope (KAN-259). */
interface FindsCityHeads
{
    /**
     * @param  list<string>  $cityIds
     * @return array<string, list<array{id: string, name: string}>> city id => heads by name; cities without one are left out
     */
    public function forCities(array $cityIds): array;
}
