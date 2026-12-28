<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\StockFiles;

use App\Modules\Inventory\Application\StockFiles\StartStockUpload;
use App\Modules\Inventory\Http\Requests\Vendor\StartStockUploadRequest;
use App\Modules\Inventory\Http\Resources\Vendor\StockUploadResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags My stock files
 */
final class StartStockUploadController
{
    /**
     * Upload a stock file.
     *
     * Gives a link to send the CSV file to; then call check. Columns: sku (or barcode), stock (empty = no change), stock_now (the
     * number at download), sold_out (yes or no), low_at ([none] = no warning), location. Up to 5,000 rows and 10 MB. 409
     * STOCK_COUNTED_BY_US when your stock is in our dark stores. Needs permission inventory.manage.
     *
     * @status 201
     */
    public function __invoke(StartStockUploadRequest $request, StartStockUpload $start): JsonResponse
    {
        return (new StockUploadResource($start($request->locationId(), (string) $request->validated('file_name'))))->response()->setStatusCode(201);
    }
}
