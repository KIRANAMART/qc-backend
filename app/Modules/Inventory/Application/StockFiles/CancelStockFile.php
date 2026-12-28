<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Domain\Models\StockFile;

/** POST /vendor/v1/inventory/stock-files/{stock_file}/cancel: only before the first row is saved. */
final class CancelStockFile
{
    public function __construct(private readonly MoveStockFile $move) {}

    public function __invoke(StockFile $file): StockFile
    {
        if ($file->status === StockFileStatus::Cancelled) {
            return $file;
        }

        return ($this->move)($file, [StockFileStatus::Uploading, StockFileStatus::Checking, StockFileStatus::Checked], StockFileStatus::Cancelled, ['finished_at' => now()])
            ?? throw StockFileException::wrongMoment($file->refresh(), 'be cancelled');
    }
}
