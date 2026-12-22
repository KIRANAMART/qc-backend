<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\ServiceAreas;

/** Part of a new area that another store already serves. */
final readonly class AreaOverlap
{
    public function __construct(
        public string $storeId,
        public string $code,
        public string $name,
        public float $areaKm2,
    ) {}
}
