<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Inventory\Infrastructure\Jobs\RunStockFile;
use Illuminate\Support\Facades\DB;

/** POST /vendor/v1/inventory/stock-files/{stock_file}/check: after the upload, or again when the check is too old. */
final class CheckStockFile
{
    public function __construct(
        private readonly StockFileStorage $storage,
        private readonly ReadStockFile $read,
    ) {}

    public function __invoke(StockFile $file): StockFile
    {
        return DB::transaction(function () use ($file): StockFile {
            $locked = StockFile::query()->lockForUpdate()->findOrFail($file->id);
            $again = in_array($locked->status, [StockFileStatus::Checked, StockFileStatus::Cancelled, StockFileStatus::Failed], true) && $locked->started_at === null && $locked->has_file;
            if (! $again && $locked->status !== StockFileStatus::Uploading) {
                throw StockFileException::wrongMoment($locked, 'be checked');
            }
            $contents = $again ? $this->storage->read($locked, StockFileStorage::FILE) : $this->uploaded($locked);
            ['columns' => $columns, 'lines' => $lines] = ($this->read)($contents, $locked->location_name);
            if (! $again) {
                // Under a new key, so whoever still has the upload link can't swap the file.
                $this->storage->save($locked, StockFileStorage::FILE, $contents);
                rescue(fn () => $this->storage->delete($locked, StockFileStorage::INCOMING));
            }
            $locked->fill([
                'status' => StockFileStatus::Checking, 'columns' => $columns, 'rows' => count($lines), 'counts' => null, 'has_file' => true, 'has_error_file' => false,
                'problem' => null, 'checked_at' => null, 'finished_at' => null, 'worked_at' => null,
            ])->save();
            RunStockFile::dispatch($locked->id)->afterCommit();

            return $locked;
        });
    }

    private function uploaded(StockFile $file): string
    {
        $size = $this->storage->size($file, StockFileStorage::INCOMING);
        if ($size === null || $size === 0) {
            throw StockFileException::badFile($size === 0 ? 'This file is empty.' : 'The file did not arrive. Send it again.');
        }
        if ($size > (int) config('inventory.vendor_stock.files.max_bytes')) {
            throw StockFileException::badFile('The file is larger than '.intdiv((int) config('inventory.vendor_stock.files.max_bytes'), 1024 * 1024).' MB.');
        }

        return $this->storage->read($file, StockFileStorage::INCOMING);
    }
}
