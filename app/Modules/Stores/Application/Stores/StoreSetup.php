<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

/** What a store needs before it can open (the map pin is always there). */
final readonly class StoreSetup
{
    public function __construct(
        public bool $serviceArea = false,
        public bool $timings = false,
    ) {}

    public function complete(): bool
    {
        return $this->serviceArea && $this->timings;
    }
}
