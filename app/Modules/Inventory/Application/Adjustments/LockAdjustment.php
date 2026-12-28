<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Models\StockAdjustment;

/** An adjustment that this staff member may decide about, locked until the transaction ends. */
final class LockAdjustment
{
    public function __construct(private readonly CurrentStaffMember $staff) {}

    public function one(string $id): StockAdjustment
    {
        return StockAdjustment::query()->lockForUpdate()->findOrFail($id);
    }

    public function toDecide(string $id): StockAdjustment
    {
        $adjustment = $this->one($id);
        if ($adjustment->status !== AdjustmentStatus::Waiting) {
            throw StockException::adjustmentDecided($adjustment);
        }
        if ($this->isOwn($adjustment) && ! $this->staff->isSuperAdmin()) {
            throw StockException::ownAdjustment();
        }

        return $adjustment;
    }

    public function isOwn(StockAdjustment $adjustment): bool
    {
        return $adjustment->created_by_id === $this->staff->id();
    }
}
