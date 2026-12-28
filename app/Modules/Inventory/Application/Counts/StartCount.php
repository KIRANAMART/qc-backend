<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Models\StockCount;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/inventory/counts. The store goes on selling while it counts. */
final class StartCount
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly PlanCount $plan,
        private readonly OpenCounts $open,
        private readonly OpenCount $openCount,
    ) {}

    public function __invoke(CountChoice $choice): StockCount
    {
        $store = $this->stores->one($choice->storeId);
        $plan = ($this->plan)($choice);
        if ($plan->packSizeIds === []) {
            throw StockException::nothingToCount();
        }

        return DB::transaction(function () use ($choice, $plan, $store): StockCount {
            $this->open->lock($store->id);
            $overlap = $this->open->with($store->id, $plan->packSizeIds);
            if ($overlap !== null) {
                throw StockException::countedAlready($overlap['count'], $overlap['products']);
            }
            $limit = (int) config('inventory.counts.max_open');
            if ($this->open->number($store->id) >= $limit) {
                throw StockException::tooManyCounts($limit);
            }

            return ($this->openCount)($choice, $plan, $store->cityId);
        });
    }
}
