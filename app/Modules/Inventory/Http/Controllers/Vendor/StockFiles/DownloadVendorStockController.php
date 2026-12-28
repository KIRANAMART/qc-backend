<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\StockFiles;

use App\Modules\Inventory\Application\StockFiles\DownloadVendorStock;
use App\Modules\Inventory\Http\Requests\Vendor\DownloadVendorStockRequest;
use Illuminate\Http\Response;

/**
 * @tags My stock files
 */
final class DownloadVendorStockController
{
    /**
     * Download my stock.
     *
     * A CSV with the products of one location, to change and send back. Products we took off sale are not in it. Up to 5,000 rows,
     * else 409 STOCK_FILE_TOO_LARGE; ask for download-size first. Needs permission inventory.view.
     */
    public function __invoke(DownloadVendorStockRequest $request, DownloadVendorStock $download): Response
    {
        return new Response($download->csv($request->filters()), 200, [
            'Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="stock-'.now('Asia/Kolkata')->format('Y-m-d').'.csv"', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
