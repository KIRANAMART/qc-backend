<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\ServiceAreas;

use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\ServiceArea;

/** Everything the service area page shows. */
final readonly class ServiceAreaView
{
    /** @param  list<ServiceArea>  $neighbours areas of other stores, with their store */
    public function __construct(
        public DarkStore $store,
        public ?ServiceArea $area,
        public ?float $areaKm2,
        public array $neighbours,
    ) {}
}
