<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Inventory\Domain\Models\StockCount;

/** What the form "New count" shows before it starts. */
final readonly class CountSize
{
    /** @param  array{count: StockCount, products: int}|null  $overlap */
    public function __construct(
        public CountPlan $plan,
        public ?array $overlap,
        public int $openCounts,
    ) {}
}
