<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\StockFiles;

use App\Modules\Inventory\Application\StockFiles\ListStockFileRows;
use App\Modules\Inventory\Application\StockFiles\OwnStockFiles;
use App\Modules\Inventory\Http\Requests\Vendor\ListStockFileRowsRequest;
use App\Modules\Inventory\Http\Resources\Vendor\StockFileRowResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags My stock files
 */
final class ListStockFileRowsController
{
    /**
     * List the rows of a stock file.
     *
     * What each row does or did, and what is wrong with the ones that are left out. Kept for 30 days. Needs permission inventory.view.
     */
    public function __invoke(string $stock_file, ListStockFileRowsRequest $request, OwnStockFiles $files, ListStockFileRows $list): AnonymousResourceCollection
    {
        return StockFileRowResource::collection($list($files->find($stock_file), $request->show(), $request->size()));
    }
}
