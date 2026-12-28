<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Application\VendorStock\SignedInVendor;
use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Partners\Contracts\FindsVendorShops;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** POST /vendor/v1/inventory/stock-files: a link to send the file of one location straight to storage. */
final class StartStockUpload
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly FindsVendorShops $shops,
        private readonly StockFileStorage $storage,
    ) {}

    /** @return array{file: StockFile, upload: FileLink} */
    public function __invoke(string $locationId, string $fileName): array
    {
        [$shop, $by] = [$this->vendor->shopThatCounts(), $this->vendor->actor()];
        $file = StockFile::query()->create([
            'vendor_id' => $shop->id, 'location_id' => $locationId, 'location_name' => $this->shops->locationNames($shop->id)[$locationId] ?? throw new ModelNotFoundException,
            'status' => StockFileStatus::Uploading, 'file_name' => $fileName, 'created_by_id' => $by->id, 'created_by_name' => $by->name,
        ])->refresh();

        return ['file' => $file, 'upload' => $this->storage->uploadLink($file)];
    }
}
