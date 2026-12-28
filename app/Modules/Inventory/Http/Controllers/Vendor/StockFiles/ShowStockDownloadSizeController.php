<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\StockFiles;

use App\Modules\Inventory\Application\StockFiles\DownloadVendorStock;
use App\Modules\Inventory\Http\Requests\Vendor\DownloadVendorStockRequest;
use Illuminate\Http\JsonResponse;

/**
 * @tags My stock files
 */
final class ShowStockDownloadSizeController
{
    /**
     * Show how large a download is.
     *
     * The number of products with the same choices as the download. Needs permission inventory.view.
     */
    public function __invoke(DownloadVendorStockRequest $request, DownloadVendorStock $download): JsonResponse
    {
        return response()->json(['data' => ['rows' => $download->size($request->filters())]]);
    }
}
