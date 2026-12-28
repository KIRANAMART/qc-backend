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
 * The only place that changes on_hand and reserved. In one transaction with whatever caused it: the stock item, a line in the
 * ledger for each change of on_hand, and the event stock_changed. Lock the items first with LockStock.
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
        foreach ($changes as $change) {
            $item = $change->item;
            $before = $item->available();
            [$onHand, $reserved] = [$item->on_hand + $change->onHand, $item->reserved + $change->reserved];
            if ($reserved < 0 || ($change->onHand !== 0) !== ($change->source !== null)) {
                throw new LogicException('Freed more than was reserved, or a movement without a source.');
            }
            if ($onHand < 0 || $reserved > $onHand) {
                throw StockException::notAvailable($item);
            }
            if ($change->onHand === 0 && $change->reserved === 0) {
                continue;
            }

            // Goods that come in bring a product back that the store had stopped keeping.
            $item->fill(['on_hand' => $onHand, 'reserved' => $reserved, 'kept' => $item->kept || $change->onHand > 0, 'stock_changed_at' => $now])->save();
            $place = ['store_id' => $item->store_id, 'vendor_id' => $item->vendor_id, 'product_id' => $item->product_id, 'pack_size_id' => $item->pack_size_id];
            $id = null;
            if ($change->source !== null) {
                $id = (new StockMovement)->newUniqueId();
                $movements[] = [
                    ...$place, 'id' => $id, 'stock_item_id' => $item->id, 'city_id' => $item->city_id, 'type' => $change->source->type->value,
                    'quantity' => $change->onHand, 'balance_after' => $onHand, 'ref_type' => $change->source->refType, 'ref_id' => $change->source->refId,
                    'ref_number' => $change->source->refNumber, 'actor_id' => $change->source->actorId, 'actor_name' => $change->source->actorName,
                    'approved_by_name' => $change->source->approvedByName, 'note' => $change->source->note, 'created_at' => $now,
                ];
            }
            $events[] = [
                ...$place, 'movement_id' => $id, 'movement_type' => $change->source?->type->value, 'quantity' => $change->onHand,
                'on_hand' => $onHand, 'reserved' => $reserved, 'available' => $item->available(), 'was_available' => $before,
            ];
            // The shop keeps its lists for a minute. Only sold out and back in stock can't wait for that.
            if (($before > 0) !== ($item->available() > 0)) {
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
