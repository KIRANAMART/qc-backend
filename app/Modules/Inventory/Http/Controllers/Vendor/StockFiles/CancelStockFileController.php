<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\StockFiles;

use App\Modules\Inventory\Application\StockFiles\CancelStockFile;
use App\Modules\Inventory\Application\StockFiles\OwnStockFiles;
use App\Modules\Inventory\Http\Resources\Vendor\StockFileResource;

/**
 * @tags My stock files
 */
final class CancelStockFileController
{
    /**
     * Cancel a stock file.
     *
     * Before it is saved, else 409 STOCK_FILE_WRONG_STATUS. It can be checked again later. Needs permission inventory.manage.
     */
    public function __invoke(string $stock_file, OwnStockFiles $files, CancelStockFile $cancel): StockFileResource
    {
        return new StockFileResource($cancel($files->find($stock_file)));
    }
}
