<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Inventory\Infrastructure\Jobs\RunStockFile;

/** Unfinished uploads after a day, files and their rows after 30 days, the list after 90, and work a dead worker left behind. */
final class CleanUpStockFiles
{
    private const LOST_AFTER_MINUTES = 15;

    public function __construct(private readonly StockFileStorage $storage) {}

    /** @return array{uploads: int, files: int, removed: int, restarted: int} */
    public function __invoke(): array
    {
        $counts = ['uploads' => 0, 'files' => 0, 'removed' => 0, 'restarted' => 0];
        foreach (StockFile::query()->where('status', StockFileStatus::Uploading)->where('created_at', '<', now()->subDay())->lazyById() as $file) {
            $this->remove($file);
            $counts['uploads']++;
        }
        // Two runs of the same work do no harm, and one that has to wait does nothing.
        foreach (StockFile::query()->whereIn('status', [StockFileStatus::Checking, StockFileStatus::Saving])->whereRaw('coalesce(worked_at, updated_at) < ?', [now()->subMinutes(self::LOST_AFTER_MINUTES)])->lazyById() as $file) {
            RunStockFile::dispatch($file->id);
            $counts['restarted']++;
        }
        $ended = StockFile::query()->whereNotIn('status', [StockFileStatus::Uploading, StockFileStatus::Checking, StockFileStatus::Saving]);
        foreach ((clone $ended)->where('created_at', '<', now()->subDays((int) config('inventory.vendor_stock.files.keep_list_days')))->lazyById() as $file) {
            $this->remove($file);
            $counts['removed']++;
        }
        foreach ((clone $ended)->whereNull('cleaned_at')->where('created_at', '<', now()->subDays((int) config('inventory.vendor_stock.files.keep_file_days')))->lazyById() as $file) {
            $this->storage->delete($file);
            $file->lines()->delete();
            $file->update(['has_file' => false, 'has_error_file' => false, 'cleaned_at' => now()]);
            $counts['files']++;
        }

        return $counts;
    }

    private function remove(StockFile $file): void
    {
        $this->storage->delete($file);
        $file->delete();
    }
}
