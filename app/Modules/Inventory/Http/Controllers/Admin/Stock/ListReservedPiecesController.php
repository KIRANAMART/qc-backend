<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Stock;

use App\Modules\Inventory\Application\Stock\ListReservedPieces;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Http\Resources\ReservedPiecesResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Stock
 */
final class ListReservedPiecesController
{
    /**
     * Show who holds the reserved pieces.
     *
     * The oldest first. For now only adjustments that wait for an approval; orders come later. Needs permission
     * inventory.overview.view.
     */
    public function __invoke(StockItem $stock_item, ListReservedPieces $list): AnonymousResourceCollection
    {
        return ReservedPiecesResource::collection($list($stock_item));
    }
}
