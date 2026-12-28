<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Catalog\Contracts\StoreGoods\ClearsShopLists;
use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Contracts\Events\StockChanged;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Support\Outbox\RecordOutboxEvent;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * The only place that changes on_hand and reserved. In one transaction with whatever caused it: the stock item, its batches, a
 * line in the ledger for each batch whose pieces changed, and the event stock_changed. Lock the items first with LockStock.
 *
 * It does not decide when goods of an order leave the shelf: the caller picks reserve(), free() or move() (docs/stock.md).
 */
final class ChangeStock
{
    private const CHUNK = 500;

    public function __construct(
        private readonly RecordOutboxEvent $outbox,
        private readonly ClearsShopLists $shopLists,
    ) {}

    /** @param  list<StockChange>  $changes */
    public function __invoke(array $changes): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Change stock inside DB::transaction(), with the stock items locked.');
        }
        $now = now();
        $movements = $events = $stores = [];
        $batches = new ItemBatches($changes);
        foreach ($changes as $change) {
            $item = $change->item;
            $available = $item->available();
            [$onHand, $reserved] = [$item->on_hand + $change->onHand, $item->reserved + $change->reserved];
            if ($reserved < 0 || ($change->onHand !== 0) !== ($change->source !== null)) {
                throw new LogicException('Freed more than was reserved, or a movement without a source.');
            }
            if ($change->onHand === 0 && $change->reserved === 0) {
                continue;
            }
            $parts = $change->onHand === 0 ? [] : $batches->split($change);
            // Out of a batch that is too old, the pieces that nobody could buy any more go first. They were reserved too.
            $unblocked = $change->batchId === null || $change->onHand >= 0 ? 0 : max(0, min($parts[0][0]->blocked, -$change->onHand + $change->reserved));
            if ($onHand < 0 || $reserved - $unblocked > $onHand) {
                throw StockException::notAvailable($item);
            }

            // Goods that come in bring a product back that the store had stopped keeping.
            $before = $item->on_hand;
            $item->fill(['on_hand' => $onHand, 'reserved' => $reserved - $unblocked, 'kept' => $item->kept || $change->onHand > 0, 'stock_changed_at' => $now])->save();
            $place = ['store_id' => $item->store_id, 'vendor_id' => $item->vendor_id, 'product_id' => $item->product_id, 'pack_size_id' => $item->pack_size_id];
            $numbers = ['on_hand' => $onHand, 'reserved' => $item->reserved, 'available' => $item->available(), 'was_available' => $available];
            if ($change->blocked !== 0) {
                $batches->block($change);
            }
            if ($change->source === null) {
                $events[] = [...$place, 'movement_id' => null, 'movement_type' => null, 'quantity' => 0, ...$numbers];
            }
            // One line in the ledger for each batch. The event has the numbers after all of them.
            foreach ($parts as [$batch, $pieces]) {
                $batch->fill(['pieces' => $batch->pieces + $pieces, 'blocked' => $batch->blocked - $unblocked])->save();
                $id = (new StockMovement)->newUniqueId();
                $movements[] = [
                    ...$place, 'id' => $id, 'stock_item_id' => $item->id, 'city_id' => $item->city_id, 'type' => $change->source->type->value,
                    'quantity' => $pieces, 'balance_after' => $before += $pieces, 'batch_id' => $batch->id, 'batch_number' => $batch->batch_number,
                    'ref_type' => $change->source->refType, 'ref_id' => $change->source->refId,
                    'ref_number' => $change->source->refNumber, 'actor_id' => $change->source->actorId, 'actor_name' => $change->source->actorName,
                    'approved_by_name' => $change->source->approvedByName, 'note' => $change->source->note, 'created_at' => $now,
                ];
                $events[] = [...$place, 'movement_id' => $id, 'movement_type' => $change->source->type->value, 'quantity' => $pieces, ...$numbers];
            }
            // The shop keeps its lists for a minute. Only sold out and back in stock can't wait for that.
            if (($available > 0) !== ($item->available() > 0)) {
                $stores[$item->store_id] = $item->store_id;
            }
        }
        foreach (array_chunk($movements, self::CHUNK) as $some) {
            StockMovement::query()->insert($some);
        }
        foreach (array_chunk($events, StockChanged::PER_EVENT) as $some) {
            $this->outbox->handle(new StockChanged($some));
        }
        $this->shopLists->clearAfterCommit(array_values($stores));
    }
}
