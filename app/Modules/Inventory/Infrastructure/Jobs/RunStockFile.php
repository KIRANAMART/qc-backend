<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Jobs;

use App\Modules\Inventory\Application\StockFiles\FailStockFile;
use App\Modules\Inventory\Application\StockFiles\FindFileOwner;
use App\Modules\Inventory\Application\StockFiles\RunStockCheck;
use App\Modules\Inventory\Application\StockFiles\SaveStockFile;
use App\Modules\Inventory\Application\StockFiles\StartNextStockFile;
use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Checks or saves a stock file of a vendor on queue "files". A big one takes several runs: after work_seconds it goes to the back. */
final class RunStockFile implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Below retry_after of the redis queue (90), else a second worker would start the same work. */
    public int $timeout = 80;

    public function __construct(public readonly string $stockFileId)
    {
        $this->onQueue('files');
    }

    /** @return list<int> seconds before the second and third try */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(FindFileOwner $owner, RunStockCheck $check, SaveStockFile $save, FailStockFile $fail, StartNextStockFile $next): void
    {
        $file = StockFile::query()->find($this->stockFileId);
        if ($file === null || ! $file->status->isWorking() || $file->waitsFor() !== null) {
            // Cancelled, finished by another run, or the one before it wakes it up.
            return;
        }
        $shop = $owner->shopOf($file);
        if ($shop === null) {
            $fail($file->id, "{$file->created_by_name} can't change this stock any more. Someone else can send the file again.");
        } elseif ($file->status === StockFileStatus::Checking) {
            $check($file, $shop);

            return;
        } elseif (! $save($file, $shop)) {
            self::dispatch($file->id);

            return;
        }
        $next($file->vendor_id);
    }

    public function failed(?Throwable $e): void
    {
        app(FailStockFile::class)($this->stockFileId, 'Something went wrong on our side. The rows saved until then are fine. Try again; if it happens again, tell us the number of this file.');
        $vendorId = StockFile::query()->whereKey($this->stockFileId)->value('vendor_id');
        if (is_string($vendorId)) {
            app(StartNextStockFile::class)($vendorId);
        }
    }
}
