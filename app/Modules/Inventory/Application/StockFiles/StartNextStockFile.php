<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Inventory\Infrastructure\Jobs\RunStockFile;

/** Files of one vendor are saved one after the other. Whoever ends one wakes up the next. */
final class StartNextStockFile
{
    public function __invoke(string $vendorId): void
    {
        $next = StockFile::query()->where('vendor_id', $vendorId)->where('status', StockFileStatus::Saving)->orderBy('queued_at')->orderBy('number')->first();
        if ($next !== null) {
            RunStockFile::dispatch($next->id);
        }
    }
}
