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
final class OpenStockFileController
{
    /**
     * Get the file itself.
     *
     * A link to the file as it was sent. 404 FILE_NOT_AVAILABLE after 30 days. Needs permission inventory.view.
     */
    public function __invoke(string $stock_file, OwnStockFiles $files, StockFileStorage $storage): StockFileLinkResource
    {
        $file = $files->find($stock_file);

        return new StockFileLinkResource($file->has_file ? $storage->downloadLink($file, StockFileStorage::FILE, $file->file_name) : throw StockFileException::noFile());
    }
}
