<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreClosure;
use App\Modules\Stores\Domain\Models\StoreTimings;
use App\Modules\Stores\Domain\OpeningHours\OpeningState;

/** Everything the timings page shows. */
final readonly class TimingsView
{
    /** @param  list<StoreClosure>  $closures running and planned ones, soonest first */
    public function __construct(
        public DarkStore $store,
        public ?StoreTimings $timings,
        public array $closures,
        /** Null without hours. */
        public ?OpeningState $now,
    ) {}
}
