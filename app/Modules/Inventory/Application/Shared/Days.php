<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Shared;

use Illuminate\Support\Carbon;

/** Whole days in India, for lists. */
final readonly class Days
{
    /** @param  Carbon  $until  the first moment after them */
    public function __construct(
        public Carbon $from,
        public Carbon $until,
    ) {}
}
