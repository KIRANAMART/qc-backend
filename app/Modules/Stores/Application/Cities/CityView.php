<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Stores\Domain\Models\City;

/** A city with what the admin web shows next to it: store numbers and its city heads. */
final readonly class CityView
{
    /** @param  list<array{id: string, name: string}>  $heads */
    public function __construct(
        public City $city,
        public CityStoreCounts $stores,
        public array $heads,
    ) {}
}
