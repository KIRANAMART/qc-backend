<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Domain\Models\StockAdjustment;

/** The line of an adjustment in the ledger: by the person who made it, also when somebody else approved it. */
final class AdjustmentMovement
{
    public static function of(StockAdjustment $adjustment, ?string $approvedByName = null): MovementSource
    {
        return new MovementSource($adjustment->reason->movement(), StockAdjustment::REF, $adjustment->id, $adjustment->displayNumber(),
            $adjustment->created_by_id, $adjustment->created_by_name, $approvedByName, $adjustment->note);
    }
}
