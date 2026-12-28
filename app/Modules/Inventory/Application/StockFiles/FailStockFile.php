<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Domain\Models\StockFile;

/** A file that can't go on. Rows saved until then stay, and the vendor can save the rest later. */
final class FailStockFile
{
    public function __construct(
        private readonly MoveStockFile $move,
        private readonly CountStockFile $count,
    ) {}

    public function __invoke(string $id, string $problem): void
    {
        $file = StockFile::query()->find($id);
        if ($file !== null) {
            ($this->move)($file, [StockFileStatus::Checking, StockFileStatus::Saving], StockFileStatus::Failed, ['problem' => $problem, 'finished_at' => now(), 'counts' => ($this->count)($file)]);
        }
    }
}
