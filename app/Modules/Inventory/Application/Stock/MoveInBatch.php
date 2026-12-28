<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;

/** For pieces that were promised to come out of a batch some time ago. What was sold of it since then comes out of the next batches. */
final class MoveInBatch
{
    /** @return list<StockChange> */
    public static function changes(StockItem $item, int $pieces, MovementSource $source, ?string $batchId, int $freed = 0): array
    {
        $there = $batchId === null || $pieces > 0 ? 0 : min(-$pieces, (int) StockBatch::query()->whereKey($batchId)->value('pieces'));
        if ($there === 0) {
            return [StockChange::move($item, $pieces, $source, $freed, $pieces > 0 ? $batchId : null)];
        }
        $changes = [StockChange::move($item, -$there, $source, min($freed, $there), $batchId)];
        if ($there < -$pieces) {
            $changes[] = StockChange::move($item, $pieces + $there, $source, $freed - min($freed, $there));
        }

        return $changes;
    }
}
