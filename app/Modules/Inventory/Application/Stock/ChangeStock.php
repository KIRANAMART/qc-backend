<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Catalog\Contracts\Listings\MarksListingsReady;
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
        private readonly ClearShopsOf $clearShops,
        private readonly MarksListingsReady $listings,
    ) {}

    /** @param  list<StockChange>  $changes */
    public function __invoke(array $changes): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Change stock inside DB::transaction(), with the stock items locked.');
        }
        $now = now();
        $movements = $events = $turned = $first = [];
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
            // What a vendor marked as sold out is not promised to anybody, whatever the number says.
            $promised = $change->source === null && $change->blocked === 0 && $change->reserved > 0;
            if ($onHand < 0 || $reserved - $unblocked > $onHand || ($promised && $item->sold_out_at !== null)) {
                throw StockException::notAvailable($item);
            }

            // Goods that come in bring a product back that the store had stopped keeping.
            $before = $item->on_hand;
            $item->fill(['on_hand' => $onHand, 'reserved' => $reserved - $unblocked, 'kept' => $item->kept || $change->onHand > 0, 'stock_changed_at' => $now]);
            if ($item->counted_at === null && $change->onHand !== 0) {
                $item->counted_at = $now;
                $first[] = $item->listing_id;
            }
            $item->save();
            if ($change->blocked !== 0) {
                $batches->block($change);
            }
            if ($change->source === null) {
                $events[] = StockEventLine::of($item, $available);
            }
            // One line in the ledger for each batch. The event has the numbers after all of them.
            foreach ($parts as [$batch, $pieces]) {
                $batch->fill(['pieces' => $batch->pieces + $pieces, 'blocked' => $batch->blocked - $unblocked])->save();
                $id = (new StockMovement)->newUniqueId();
                $movements[] = [
                    'id' => $id, 'stock_item_id' => $item->id, 'store_id' => $item->store_id, 'location_id' => $item->location_id, 'vendor_id' => $item->vendor_id,
                    'product_id' => $item->product_id, 'pack_size_id' => $item->pack_size_id, 'city_id' => $item->city_id, 'type' => $change->source->type->value,
                    'quantity' => $pieces, 'balance_after' => $before += $pieces, 'batch_id' => $batch->id, 'batch_number' => $batch->batch_number,
                    'ref_type' => $change->source->refType, 'ref_id' => $change->source->refId,
                    'ref_number' => $change->source->refNumber, 'actor_id' => $change->source->actorId, 'actor_name' => $change->source->actorName,
                    'approved_by_name' => $change->source->approvedByName, 'note' => $change->source->note, 'created_at' => $now,
                ];
                $events[] = StockEventLine::of($item, $available, $id, $change->source->type->value, $pieces);
            }
            if (($available > 0) !== ($item->available() > 0)) {
                $turned[] = $item;
            }
        }
        foreach (array_chunk($movements, self::CHUNK) as $some) {
            StockMovement::query()->insert($some);
        }
        foreach (array_chunk($events, StockChanged::PER_EVENT) as $some) {
            $this->outbox->handle(new StockChanged($some));
        }
        ($this->clearShops)($turned);
        // A vendor's product with a price goes on sale with its first pieces.
        $first = array_values(array_filter($first));
        if ($first !== []) {
            $this->listings->stockCounted($first);
        }
    }
}
