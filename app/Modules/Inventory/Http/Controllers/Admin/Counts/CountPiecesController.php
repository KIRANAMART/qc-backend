<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Counts;

use App\Modules\Inventory\Application\Counts\CountPieces;
use App\Modules\Inventory\Application\Counts\DescribeCountLines;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Http\Requests\Admin\Counts\CountPiecesRequest;
use App\Modules\Inventory\Http\Resources\StockCountLineResource;

/**
 * @tags Stock counts
 */
final class CountPiecesController
{
    /**
     * Save how many pieces are there.
     *
     * Several people can count in one list; the later count of a product wins, and the answer has what is saved. 409
     * COUNT_NOT_COUNTING when somebody finished or cancelled it. Needs permission inventory.audits.edit.
     */
    public function __invoke(StockCount $stock_count, string $count_line, CountPiecesRequest $request, CountPieces $save, DescribeCountLines $describe): StockCountLineResource
    {
        $line = $save($stock_count->id, strtolower($count_line), $request->pieces(), $request->countedAt());

        return new StockCountLineResource($describe->many($stock_count, [$line])[0]);
    }
}
