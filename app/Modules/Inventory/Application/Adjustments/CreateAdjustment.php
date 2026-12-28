<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\FindPieceValues;
use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\PieceValue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * POST /admin/v1/inventory/adjustments. A small one changes the stock at once. A large one waits for somebody else, and what
 * it takes out is off sale until then.
 */
final class CreateAdjustment
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly LockStock $lock,
        private readonly FindsPackSizes $packSizes,
        private readonly FindPieceValues $values,
        private readonly ChangeStock $change,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(NewAdjustment $new): StockAdjustment
    {
        try {
            return DB::transaction(fn (): StockAdjustment => $this->create($new));
        } catch (UniqueConstraintViolationException) {
            // The same key at the same moment for another product.
            throw StockException::keyReused();
        }
    }

    private function create(NewAdjustment $new): StockAdjustment
    {
        // The lock also lets a second tap on "Save" wait for the first one.
        $item = $this->lock->one($new->stockItemId);
        $this->stores->one($item->store_id);
        $before = StockAdjustment::query()->where('created_by_id', $this->staff->id())->where('idempotency_key', $new->idempotencyKey)->first();
        if ($before !== null) {
            return $this->isSame($before, $new) ? $before : throw StockException::keyReused();
        }
        if ($item->on_hand !== $new->seenOnHand) {
            throw StockException::changedMeanwhile($item);
        }
        $batch = $new->batchId === null ? null : StockBatch::query()->where('stock_item_id', $item->id)->findOrFail($new->batchId);
        if ($batch !== null && -$new->quantity > $batch->pieces) {
            throw StockException::notInBatch($batch);
        }
        // Pieces of a batch that is too old are off sale already, so they can be taken out too.
        $offSale = min(max(0, -$new->quantity), $batch->blocked ?? 0);
        if (-$new->quantity - $offSale > $item->available()) {
            throw StockException::notAvailable($item);
        }

        $value = $this->valueOf($item);
        $waits = ApprovalLimit::isAbove($value === null ? null : abs($new->quantity) * $value->paise);
        $adjustment = StockAdjustment::query()->create([
            'stock_item_id' => $item->id, 'batch_id' => $batch?->id, 'store_id' => $item->store_id, 'city_id' => $item->city_id,
            'pack_size_id' => $item->pack_size_id, 'product_id' => $item->product_id,
            'reason' => $new->reason, 'quantity' => $new->quantity, 'note' => $new->note,
            'piece_value_paise' => $value?->paise, 'value_basis' => $value?->basis,
            'status' => $waits ? AdjustmentStatus::Waiting : AdjustmentStatus::Saved,
            'idempotency_key' => $new->idempotencyKey, 'created_by_id' => $this->staff->id(), 'created_by_name' => $this->staff->name(),
        ])->refresh();
        if (! $waits) {
            ($this->change)([StockChange::move($item, $adjustment->quantity, AdjustmentMovement::of($adjustment), batchId: $batch?->id)]);
        } elseif ($adjustment->heldPieces() > 0) {
            ($this->change)([
                ...($batch === null || $offSale === 0 ? [] : [StockChange::block($item, $batch->id, -$offSale)]),
                StockChange::reserve($item, $adjustment->heldPieces()),
            ]);
        }
        $this->audit->record('inventory', $waits ? 'adjustment.sent_for_approval' : 'adjustment.saved', 'stock_adjustment', $adjustment->id,
            after: ['number' => $adjustment->displayNumber(), 'reason' => $new->reason->value, 'quantity' => $new->quantity], reason: $new->note, cityId: $item->city_id, storeId: $item->store_id);

        return $adjustment;
    }

    private function valueOf(StockItem $item): ?PieceValue
    {
        return ($this->values)($item->store_id, $this->packSizes->byIds([$item->pack_size_id]))[$item->pack_size_id] ?? null;
    }

    private function isSame(StockAdjustment $before, NewAdjustment $new): bool
    {
        return $before->stock_item_id === $new->stockItemId && $before->batch_id === $new->batchId && $before->reason === $new->reason
            && $before->quantity === $new->quantity && $before->note === $new->note;
    }
}
