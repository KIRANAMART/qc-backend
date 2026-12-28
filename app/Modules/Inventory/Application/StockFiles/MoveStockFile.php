<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use Illuminate\Support\Facades\DB;

/** Moves a file from one status to the next, once: two clicks, or a click and a worker, never both win. */
final class MoveStockFile
{
    /**
     * @param  list<StockFileStatus>  $from
     * @param  array<string, mixed>  $fields
     * @return StockFile|null null when it was not in one of these statuses any more
     */
    public function __invoke(StockFile $file, array $from, StockFileStatus $to, array $fields = []): ?StockFile
    {
        return DB::transaction(function () use ($file, $from, $to, $fields): ?StockFile {
            $locked = StockFile::query()->lockForUpdate()->findOrFail($file->id);
            if (! in_array($locked->status, $from, true)) {
                return null;
            }
            $locked->fill([...$fields, 'status' => $to])->save();

            return $locked;
        });
    }
}
