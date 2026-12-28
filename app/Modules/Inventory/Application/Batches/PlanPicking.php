<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Inventory\Contracts\Batches\PickBatch;
use App\Modules\Inventory\Contracts\Batches\PlansPicking;
use App\Modules\Inventory\Domain\Models\StockBatch;

final class PlanPicking implements PlansPicking
{
    public function of(string $storeId, array $pieces): array
    {
        $plan = array_map(fn (): array => [], $pieces);
        foreach (StockBatch::firstOut(BatchesOnShelf::query([$storeId])->whereIn('pack_size_id', array_keys($pieces)))->get() as $batch) {
            $take = min($pieces[$batch->pack_size_id], $batch->free());
            if ($take > 0) {
                $plan[$batch->pack_size_id][] = new PickBatch($batch->id, $batch->batch_number, $batch->expires_on, $take);
                $pieces[$batch->pack_size_id] -= $take;
            }
        }

        return $plan;
    }
}
