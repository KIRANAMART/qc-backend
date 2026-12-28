<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\StockBatch;
use Illuminate\Support\Facades\DB;

/** Every night, just after midnight in India. */
final class BlockAllOverdue
{
    private const AT_ONCE = 100;

    public function __construct(
        private readonly LockStock $lock,
        private readonly BlockOverdue $block,
    ) {}

    /** @return int how many products of stores it looked at */
    public function __invoke(): int
    {
        $today = IndianDay::today();
        $items = StockBatch::query()->where('pieces', '>', 0)
            ->where(fn ($query) => $query->where(fn ($old) => $old->where('sell_until', '<', $today)->whereColumn('blocked', '<', 'pieces'))
                ->orWhere(fn ($good) => $good->where('sell_until', '>=', $today)->where('blocked', '>', 0)))
            ->distinct()->orderBy('stock_item_id')->pluck('stock_item_id');
        foreach ($items->chunk(self::AT_ONCE) as $some) {
            DB::transaction(fn () => ($this->block)(array_values($this->lock->some(array_values($some->all())))));
        }

        return $items->count();
    }
}
