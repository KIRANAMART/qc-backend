<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\StockFiles;

use App\Modules\Inventory\Application\StockFiles\OwnStockFiles;
use App\Modules\Inventory\Http\Resources\Vendor\StockFileResource;

/**
 * @tags My stock files
 */
final class ShowStockFileController
{
    /**
     * Show a stock file.
     *
     * By id or number (SF-000012): its result, or how far it is. Needs permission inventory.view.
     */
    public function __invoke(string $stock_file, OwnStockFiles $files): StockFileResource
    {
        return new StockFileResource($files->find($stock_file));
    }
}
