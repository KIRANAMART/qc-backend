<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Inventory\Domain\Models\StockFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** The files of the signed-in vendor. One of another vendor is a 404. */
final class OwnStockFiles
{
    public function __construct(private readonly CurrentVendorUser $user) {}

    /** @return Builder<StockFile> */
    public function query(): Builder
    {
        return StockFile::query()->where('vendor_id', $this->user->vendorId() ?? throw new ModelNotFoundException);
    }

    /** By id or by the number vendors see (SF-000012). */
    public function find(string $key): StockFile
    {
        return $this->query()->where(strlen($key) === 26 ? ['id' => strtolower($key)] : ['number' => (int) substr($key, 3)])->firstOrFail();
    }
}
