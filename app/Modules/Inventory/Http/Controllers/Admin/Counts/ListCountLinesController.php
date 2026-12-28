<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Counts;

use App\Modules\Inventory\Application\Counts\ListCountLines;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Http\Requests\Admin\Counts\ListCountLinesRequest;
use App\Modules\Inventory\Http\Resources\StockCountLineResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Stock counts
 */
final class ListCountLinesController
{
    /**
     * List the products of a stock count.
     *
     * In the order of the list, 50 per page (max 200). While it is counted, nothing says how many are expected. Afterwards the
     * most expensive differences come first. Needs permission inventory.audits.view.
     */
    public function __invoke(StockCount $stock_count, ListCountLinesRequest $request, ListCountLines $list): AnonymousResourceCollection
    {
        return StockCountLineResource::collection($list($stock_count, $request->filters())->withPath($request->url())->withQueryString());
    }
}
