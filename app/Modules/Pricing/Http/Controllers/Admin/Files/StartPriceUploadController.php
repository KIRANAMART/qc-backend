<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Files;

use App\Modules\Pricing\Application\Files\StartPriceUpload;
use App\Modules\Pricing\Http\Requests\Admin\Files\StartPriceUploadRequest;
use App\Modules\Pricing\Http\Resources\PriceUploadResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Price files
 */
final class StartPriceUploadController
{
    /**
     * Upload a price file.
     *
     * Gives a link to send the CSV file to; then call check. Columns: store_code (or a city code for all its stores), sku,
     * selling_price (empty = no change, [rule] = back to the rule), buying_cost, note. Up to 5,000 lines and 10 MB. Needs
     * permission pricing.price-list.edit.
     *
     * @status 201
     */
    public function __invoke(StartPriceUploadRequest $request, StartPriceUpload $start): JsonResponse
    {
        return (new PriceUploadResource($start((string) $request->validated('file_name'))))->response()->setStatusCode(201);
    }
}
