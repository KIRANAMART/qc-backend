<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Batches\BlockOverdue;
use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Application\Stock\MoveInBatch;
use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Domain\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/inventory/adjustments/{stock_adjustment}/reverse. Nothing is deleted: a second movement takes it back. */
final class ReverseAdjustment
{
    public function __construct(
        private readonly LockAdjustment $adjustments,
        private readonly LockStock $lock,
        private readonly ChangeStock $change,
        private readonly BlockOverdue $blockOverdue,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id): StockAdjustment
    {
        return DB::transaction(function () use ($id): StockAdjustment {
            $adjustment = $this->adjustments->one($id);
            if ($adjustment->status !== AdjustmentStatus::Saved) {
                throw StockException::cannotReverse($adjustment);
            }
            // Else one person could undo what needed two.
            if (ApprovalLimit::isAbove($adjustment->valuePaise()) && ! $this->staff->can('inventory.adjustments.approve')) {
                throw StockException::reverseNeedsApprover();
            }
            $item = $this->lock->one($adjustment->stock_item_id);
            $source = new MovementSource(MovementType::Reversal, StockAdjustment::REF, $adjustment->id, $adjustment->displayNumber(), $this->staff->id(), $this->staff->name());
            // Every batch gets its own pieces back.
            foreach (StockMovement::query()->where('ref_type', StockAdjustment::REF)->where('ref_id', $adjustment->id)->orderBy('seq')->get() as $movement) {
                ($this->change)(MoveInBatch::changes($item, -$movement->quantity, $source, $movement->batch_id));
            }
            ($this->blockOverdue)([$item]);
            $adjustment->update(['status' => AdjustmentStatus::Reversed, 'reversed_by_id' => $this->staff->id(), 'reversed_by_name' => $this->staff->name(), 'reversed_at' => now()]);
            $this->audit->record('inventory', 'adjustment.reversed', 'stock_adjustment', $adjustment->id,
                ['status' => AdjustmentStatus::Saved->value], ['status' => AdjustmentStatus::Reversed->value, 'number' => $adjustment->displayNumber()], cityId: $adjustment->city_id, storeId: $adjustment->store_id);

            return $adjustment;
        });
    }
}
