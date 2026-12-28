<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\StockFiles;

use App\Modules\Inventory\Application\StockFiles\CheckStockFile;
use App\Modules\Inventory\Application\StockFiles\OwnStockFiles;
use App\Modules\Inventory\Http\Resources\Vendor\StockFileResource;

/**
 * @tags My stock files
 */
final class CheckStockFileController
{
    /**
     * Check a stock file.
     *
     * After the upload, or again when the check is too old. Nothing is saved yet. A file we can't use, or one for another location,
     * gives 400 at once; the rows are checked in the background, so ask for the file until its status is checked. 409
     * STOCK_FILE_WRONG_STATUS when it started already. Needs permission inventory.manage.
     */
    public function __invoke(string $stock_file, OwnStockFiles $files, CheckStockFile $check): StockFileResource
    {
        return new StockFileResource($check($files->find($stock_file))->refresh());
    }
}
