<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

final readonly class CountView
{
    /**
     * @param  StockCount|null  $againOf  the count this one checks again
     * @param  StockCount|null  $countedAgainIn  the count that checks lines of this one again
     */
    public function __construct(
        public StockCount $count,
        public DarkStoreSummary $store,
        public CountTotals $totals,
        public ?StockCount $againOf,
        public ?StockCount $countedAgainIn,
        public bool $countedByMe,
    ) {}

    /** Nobody typed anything for two days. */
    public function isQuiet(): bool
    {
        return $this->count->status === CountStatus::Counting
            && ($this->count->last_counted_at ?? $this->count->created_at)->lt(now()->subHours((int) config('inventory.counts.quiet_hours')));
    }

    /** Whoever counts must not see what the computer expects. */
    public function showsDifferences(): bool
    {
        return $this->count->submitted_at !== null;
    }
}
