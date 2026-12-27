<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Cities;

/** City names for records of other modules that only hold a city id (KAN-314). */
interface FindsCities
{
    /**
     * @param  list<string>  $ids
     * @return array<string, CitySummary> city id => city; unknown ids are left out
     */
    public function byIds(array $ids): array;

    /** @return array<string, CitySummary> city id => city, A to Z; also cities that are not live yet (KAN-442) */
    public function all(): array;
}
