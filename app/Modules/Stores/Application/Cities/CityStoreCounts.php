<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

/** Dark stores of one city: all of them, open now, and ready to take orders (open + service area + timings). */
final readonly class CityStoreCounts
{
    public function __construct(
        public int $total = 0,
        public int $open = 0,
        public int $ready = 0,
    ) {}
}
