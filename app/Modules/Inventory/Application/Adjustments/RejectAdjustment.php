<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Batches\BlockOverdue;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/inventory/adjustments/{stock_adjustment}/reject. The pieces it held are for sale again. */
final class RejectAdjustment
{
    public function __construct(
        private readonly LockAdjustment $adjustments,
        private readonly LockStock $lock,
        private readonly ChangeStock $change,
        private readonly BlockOverdue $blockOverdue,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id, string $reason): StockAdjustment
    {
        return DB::transaction(function () use ($id, $reason): StockAdjustment {
            $adjustment = $this->adjustments->toDecide($id);
            if ($adjustment->heldPieces() > 0) {
                $item = $this->lock->one($adjustment->stock_item_id);
                ($this->change)([StockChange::free($item, $adjustment->heldPieces())]);
            }
            $adjustment->update([
                'status' => AdjustmentStatus::Rejected, 'decided_by_id' => $this->staff->id(), 'decided_by_name' => $this->staff->name(), 'decided_at' => now(), 'decision_note' => $reason,
            ]);
            if (isset($item)) {
                ($this->blockOverdue)([$item]);
            }
            $this->audit->record('inventory', 'adjustment.rejected', 'stock_adjustment', $adjustment->id,
                ['status' => AdjustmentStatus::Waiting->value], ['status' => AdjustmentStatus::Rejected->value, 'number' => $adjustment->displayNumber()], $reason, cityId: $adjustment->city_id, storeId: $adjustment->store_id);

            return $adjustment;
        });
    }
}
