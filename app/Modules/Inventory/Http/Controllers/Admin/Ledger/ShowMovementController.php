<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Ledger;

use App\Modules\Inventory\Application\Ledger\DescribeMovements;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Modules\Inventory\Http\Resources\StockMovementResource;

/**
 * @tags Stock ledger
 */
final class ShowMovementController
{
    /**
     * Show a stock movement.
     *
     * Needs permission inventory.ledger.view.
     */
    public function __invoke(StockMovement $stock_movement, DescribeMovements $describe): StockMovementResource
    {
        return new StockMovementResource($describe([$stock_movement])[$stock_movement->id]);
    }
}
