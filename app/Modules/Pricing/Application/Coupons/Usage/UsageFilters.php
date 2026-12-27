<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Usage;

use Carbon\CarbonInterface;

/** Orders placed from $from until just before $until, in one city or store if given. */
final readonly class UsageFilters
{
    public function __construct(
        public CarbonInterface $from,
        public CarbonInterface $until,
        public ?string $cityId,
        public ?string $storeId,
    ) {}
}
