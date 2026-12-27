<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Prices;

use App\Modules\Pricing\Application\Files\DownloadPrices;
use App\Modules\Pricing\Http\Requests\Admin\Prices\DownloadPricesRequest;
use Illuminate\Http\JsonResponse;

/**
 * @tags Price files
 */
final class ShowDownloadSizeController
{
    /**
     * Size of a download.
     *
     * How many lines "Download prices" would have with these filters. Needs permission pricing.price-list.view.
     *
     * @response array{data: array{rows: int, pack_sizes: int, stores: int, max_rows: int}}
     */
    public function __invoke(DownloadPricesRequest $request, DownloadPrices $download): JsonResponse
    {
        return new JsonResponse(['data' => [...$download->size($request->filters()), 'max_rows' => (int) config('pricing.files.max_rows')]]);
    }
}
