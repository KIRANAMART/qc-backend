<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Application\Stock\MoveInBatch;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/inventory/adjustments/{stock_adjustment}/approve. Only now the stock changes. */
final class ApproveAdjustment
{
    public function __construct(
        private readonly LockAdjustment $adjustments,
        private readonly LockStock $lock,
        private readonly ChangeStock $change,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id): StockAdjustment
    {
        return DB::transaction(function () use ($id): StockAdjustment {
            $adjustment = $this->adjustments->toDecide($id);
            ($this->change)(MoveInBatch::changes($this->lock->one($adjustment->stock_item_id), $adjustment->quantity,
                AdjustmentMovement::of($adjustment, $this->staff->name()), $adjustment->batch_id, freed: $adjustment->heldPieces()));
            $adjustment->update(['status' => AdjustmentStatus::Saved, 'decided_by_id' => $this->staff->id(), 'decided_by_name' => $this->staff->name(), 'decided_at' => now()]);
            // Only a super admin gets here with an own one.
            $this->audit->record('inventory', $this->adjustments->isOwn($adjustment) ? 'adjustment.approved_own' : 'adjustment.approved', 'stock_adjustment', $adjustment->id,
                ['status' => AdjustmentStatus::Waiting->value], ['status' => AdjustmentStatus::Saved->value, 'number' => $adjustment->displayNumber()], cityId: $adjustment->city_id, storeId: $adjustment->store_id);

            return $adjustment;
        });
    }
}
