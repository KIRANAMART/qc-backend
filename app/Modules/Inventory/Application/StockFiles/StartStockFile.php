<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Application\VendorStock\SignedInVendor;
use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Inventory\Infrastructure\Jobs\RunStockFile;
use Illuminate\Support\Facades\DB;

/** POST /vendor/v1/inventory/stock-files/{stock_file}/start: after the check, or to save the rest after an error. */
final class StartStockFile
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly CountStockFile $count,
    ) {}

    public function __invoke(StockFile $file, bool $confirmLookAgain): StockFile
    {
        $this->vendor->shopThatCounts();
        $by = $this->vendor->actor();

        return DB::transaction(function () use ($file, $by, $confirmLookAgain): StockFile {
            $locked = StockFile::query()->lockForUpdate()->findOrFail($file->id);
            if ($locked->status === StockFileStatus::Saving) {
                // A second click.
                return $locked;
            }
            $goOn = $locked->status === StockFileStatus::Failed && $locked->started_at !== null && $locked->cleaned_at === null;
            if (! $goOn && $locked->status !== StockFileStatus::Checked) {
                throw StockFileException::wrongMoment($locked, 'be saved');
            }
            // Going on is fine later too: a number that moved since the check is left out.
            if (! $goOn && ($locked->checked_at === null || $locked->checked_at->lt(now()->subHours((int) config('inventory.vendor_stock.files.check_hours'))))) {
                throw StockFileException::checkTooOld();
            }
            $counts = ($this->count)($locked);
            if ($counts['change'] === 0) {
                throw StockFileException::nothingToSave();
            }
            if (! $goOn && $counts['look_again'] > 0 && ! $confirmLookAgain) {
                throw StockFileException::needsConfirmation($counts['look_again']);
            }
            $locked->fill([
                'status' => StockFileStatus::Saving, 'started_at' => $locked->started_at ?? now(), 'queued_at' => now(), 'finished_at' => null, 'worked_at' => null, 'problem' => null, 'counts' => $counts,
                // The history names who pressed the button.
                'created_by_id' => $by->id, 'created_by_name' => $by->name,
            ])->save();
            RunStockFile::dispatch($locked->id)->afterCommit();

            return $locked;
        });
    }
}
