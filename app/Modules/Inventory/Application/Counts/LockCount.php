<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Domain\Models\StockCount;

/** A count in the right state, locked until the transaction ends. */
final class LockCount
{
    public function counting(string $id): StockCount
    {
        $count = StockCount::query()->lockForUpdate()->findOrFail($id);

        return $count->status === CountStatus::Counting ? $count : throw StockException::countNotOpen($count);
    }

    public function toReview(string $id): StockCount
    {
        $count = StockCount::query()->lockForUpdate()->findOrFail($id);

        return $count->status === CountStatus::ToReview ? $count : throw StockException::countDecided($count);
    }
}
