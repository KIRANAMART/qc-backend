<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Support\Facades\DB;

/** The check in the background. All in one go; safe to run twice. */
final class RunStockCheck
{
    public function __construct(
        private readonly StockFileStorage $storage,
        private readonly ReadStockFile $read,
        private readonly CheckStockLines $check,
        private readonly CountStockFile $count,
        private readonly WriteStockErrors $errors,
        private readonly MoveStockFile $move,
    ) {}

    public function __invoke(StockFile $file, VendorShop $shop): void
    {
        $lines = ($this->read)($this->storage->read($file, StockFileStorage::FILE), $file->location_name)['lines'];
        DB::transaction(fn () => ($this->check)($file, $shop, $lines));
        $hasErrorFile = ($this->errors)($file);
        ($this->move)($file, [StockFileStatus::Checking], StockFileStatus::Checked, ['checked_at' => now(), 'has_error_file' => $hasErrorFile, 'counts' => ($this->count)($file)]);
    }
}
