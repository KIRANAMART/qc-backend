<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;

/** The batches of the stock items of one change, for ChangeStock. Whoever locked the stock item has its batches too. */
final class ItemBatches
{
    /** @var array<string, array<string, StockBatch>> stock item id => batch id => batch, the one to sell first first */
    private array $batches = [];

    /** @param  list<StockChange>  $changes */
    public function __construct(array $changes)
    {
        $moved = array_filter($changes, fn (StockChange $change): bool => $change->onHand !== 0 || $change->blocked !== 0);
        $items = array_values(array_unique(array_map(fn (StockChange $change): string => $change->item->id, $moved)));
        $named = array_values(array_filter(array_map(fn (StockChange $change): ?string => $change->batchId, $moved)));
        foreach (array_chunk($items, 500) as $some) {
            $found = StockBatch::query()->whereIn('stock_item_id', $some)->where(fn ($query) => $query->where('pieces', '>', 0)->orWhereIn('id', $named)
                ->orWhere(fn ($unknown) => $unknown->whereNull('batch_number')->whereNull('expires_on')));
            foreach (StockBatch::firstOut($found)->get() as $batch) {
                $this->batches[$batch->stock_item_id][$batch->id] = $batch;
            }
        }
    }

    /**
     * Which batches the pieces of a change come from or go to.
     *
     * @return list<array{0: StockBatch, 1: int}> batch, pieces
     */
    public function split(StockChange $change): array
    {
        $item = $change->item;
        if ($change->batchId !== null) {
            $batch = $this->batches[$item->id][$change->batchId];
            if ($batch->pieces + $change->onHand < 0) {
                throw StockException::notInBatch($batch);
            }

            return [[$batch, $change->onHand]];
        }
        if ($change->onHand > 0) {
            return [[$this->unknown($item), $change->onHand]];
        }
        $left = -$change->onHand;
        $parts = [];
        foreach ($this->batches[$item->id] ?? [] as $batch) {
            $pieces = min($left, $batch->free());
            if ($pieces > 0) {
                $parts[] = [$batch, -$pieces];
                $left -= $pieces;
            }
        }
        if ($left > 0) {
            throw StockException::notAvailable($item);
        }

        return $parts;
    }

    public function block(StockChange $change): void
    {
        $batch = $this->batches[$change->item->id][(string) $change->batchId];
        $batch->fill(['blocked' => $batch->blocked + $change->blocked])->save();
    }

    private function unknown(StockItem $item): StockBatch
    {
        $batch = array_find($this->batches[$item->id] ?? [], fn (StockBatch $batch): bool => $batch->batch_number === null && $batch->expires_on === null)
            ?? StockBatch::query()->create([
                'stock_item_id' => $item->id, 'store_id' => $item->store_id, 'city_id' => $item->city_id,
                'pack_size_id' => $item->pack_size_id, 'product_id' => $item->product_id, 'received_on' => IndianDay::today(),
            ]);

        return $this->batches[$item->id][$batch->id] = $batch;
    }
}
