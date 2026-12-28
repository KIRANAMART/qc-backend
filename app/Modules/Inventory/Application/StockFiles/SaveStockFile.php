<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Enums\StockFileRowStatus;
use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Support\Facades\DB;

/**
 * Saves the checked rows, some at a time: the numbers, their ledger lines and events, and the rows themselves in one
 * transaction. So a run that dies half way goes on where it was, and no row is saved twice.
 */
final class SaveStockFile
{
    private const CHUNK = 200;

    public function __construct(
        private readonly SaveStockLines $save,
        private readonly CountStockFile $count,
        private readonly WriteStockErrors $errors,
        private readonly MoveStockFile $move,
    ) {}

    /** @return bool is it finished? */
    public function __invoke(StockFile $file, VendorShop $shop): bool
    {
        $until = microtime(true) + (int) config('inventory.vendor_stock.files.work_seconds');
        while ($this->part($file, $shop)) {
            if (microtime(true) >= $until) {
                return false;
            }
        }
        $hasErrorFile = ($this->errors)($file);
        ($this->move)($file, [StockFileStatus::Saving], StockFileStatus::Saved, ['finished_at' => now(), 'has_error_file' => $hasErrorFile, 'counts' => ($this->count)($file)]);

        return true;
    }

    /** @return bool is there more? */
    private function part(StockFile $file, VendorShop $shop): bool
    {
        return DB::transaction(function () use ($file, $shop): bool {
            // Also keeps a second worker with the same file waiting.
            $saving = StockFile::query()->whereKey($file->id)->where('status', StockFileStatus::Saving)->toBase()->update(['worked_at' => now()]);
            $lines = $saving === 0 ? [] : array_values($file->lines()->where('status', StockFileRowStatus::Checked)->orderBy('line')->limit(self::CHUNK)->get()->all());
            if ($lines === []) {
                return false;
            }
            ($this->save)($file, $shop, $lines);

            return true;
        });
    }
}
