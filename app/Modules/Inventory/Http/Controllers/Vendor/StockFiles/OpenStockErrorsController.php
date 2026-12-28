<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\StockFiles;

use App\Modules\Inventory\Application\StockFiles\OwnStockFiles;
use App\Modules\Inventory\Application\StockFiles\StockFileException;
use App\Modules\Inventory\Application\StockFiles\StockFileStorage;
use App\Modules\Inventory\Http\Resources\Vendor\StockFileLinkResource;

/**
 * @tags My stock files
 */
final class OpenStockErrorsController
{
    /**
     * Get the rows with a problem.
     *
     * A link to a CSV with the rows that were left out, their line and what to correct, ready to send again. 404 FILE_NOT_AVAILABLE
     * without problems or after 30 days. Needs permission inventory.view.
     */
    public function __invoke(string $stock_file, OwnStockFiles $files, StockFileStorage $storage): StockFileLinkResource
    {
        $file = $files->find($stock_file);

        return new StockFileLinkResource($file->has_error_file ? $storage->downloadLink($file, StockFileStorage::PROBLEMS, $file->displayNumber().'-problems.csv') : throw StockFileException::noFile());
    }
}
