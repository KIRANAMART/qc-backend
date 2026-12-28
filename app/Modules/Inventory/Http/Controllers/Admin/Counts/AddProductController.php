<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Counts;

use App\Modules\Inventory\Application\Counts\AddProductToCount;
use App\Modules\Inventory\Application\Counts\DescribeCountLines;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Http\Requests\Admin\Counts\AddCountProductRequest;
use App\Modules\Inventory\Http\Resources\StockCountLineResource;

/**
 * @tags Stock counts
 */
final class AddProductController
{
    /**
     * Add a product to a stock count.
     *
     * For something on the shelf that is not in the list. A product that is in it already gives its line. 404 for an unknown
     * product or barcode. 409: COUNT_NOT_COUNTING, COUNT_OVERLAPS. Needs permission inventory.audits.edit.
     */
    public function __invoke(StockCount $stock_count, AddCountProductRequest $request, AddProductToCount $add, DescribeCountLines $describe): StockCountLineResource
    {
        $line = $add($stock_count->id, $request->packSizeId(), $request->barcode());

        return new StockCountLineResource($describe->many($stock_count, [$line])[0]);
    }
}
