<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Prices;

use App\Modules\Pricing\Application\Files\DownloadPrices;
use App\Modules\Pricing\Http\Requests\Admin\Prices\DownloadPricesRequest;
use Illuminate\Http\Response;

/**
 * @tags Price files
 */
final class DownloadPricesController
{
    /**
     * Download prices.
     *
     * A CSV with one line per pack size and store, to change and send back. Up to 5,000 lines, else 409 PRICE_FILE_TOO_LARGE; ask
     * for download-size first. Holds buying costs, so keep it inside the company. Needs permission pricing.price-list.view.
     */
    public function __invoke(DownloadPricesRequest $request, DownloadPrices $download): Response
    {
        return new Response($download->csv($request->filters()), 200, [
            'Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="prices-'.now('Asia/Kolkata')->format('Y-m-d').'.csv"', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
