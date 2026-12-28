<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** One store in the report of all stores. */
final readonly class StoreExpiry
{
    /** @param  array<string, array{batches: int, pieces: int, value_paise: int}>  $tabs  soon, take_off and no_date */
    public function __construct(
        public DarkStoreSummary $store,
        public array $tabs,
    ) {}
}
