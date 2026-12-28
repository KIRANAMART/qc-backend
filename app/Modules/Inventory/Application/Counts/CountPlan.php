<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

/** The lines of a count before it starts. */
final readonly class CountPlan
{
    /** @param  list<string>  $packSizeIds  in the order of the list */
    public function __construct(
        public array $packSizeIds,
        public string $title,
    ) {}

    public function minutes(): int
    {
        return (int) ceil(count($this->packSizeIds) * (int) config('inventory.counts.seconds_per_product') / 60);
    }
}
