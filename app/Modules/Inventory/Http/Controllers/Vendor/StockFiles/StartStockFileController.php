<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\StockFiles;

use App\Modules\Inventory\Application\StockFiles\OwnStockFiles;
use App\Modules\Inventory\Application\StockFiles\StartStockFile;
use App\Modules\Inventory\Http\Requests\Vendor\StartStockFileRequest;
use App\Modules\Inventory\Http\Resources\Vendor\StockFileResource;

/**
 * @tags My stock files
 */
final class StartStockFileController
{
    /**
     * Save the checked stock.
     *
     * Or the rest, after it failed half way. Runs in the background, one file of your shop after the other; rows with a problem, and
     * numbers that changed after the check, are left out. 409: STOCK_FILE_CHECK_TOO_OLD after an hour, STOCK_FILE_NOTHING_TO_DO,
     * STOCK_FILE_NEEDS_CONFIRMATION without confirm_look_again, STOCK_FILE_WRONG_STATUS. Needs permission inventory.manage.
     */
    public function __invoke(string $stock_file, StartStockFileRequest $request, OwnStockFiles $files, StartStockFile $start): StockFileResource
    {
        return new StockFileResource($start($files->find($stock_file), $request->boolean('confirm_look_again'))->refresh());
    }
}
