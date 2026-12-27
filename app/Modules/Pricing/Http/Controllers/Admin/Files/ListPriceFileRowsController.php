<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Files;

use App\Modules\Pricing\Application\Files\ListPriceFileRows;
use App\Modules\Pricing\Application\Files\PriceFileAccess;
use App\Modules\Pricing\Http\Requests\Admin\Files\ListPriceFileRowsRequest;
use App\Modules\Pricing\Http\Resources\PriceFileRowResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Price files
 */
final class ListPriceFileRowsController
{
    /**
     * List the lines of a price file.
     *
     * What each line does, and what is wrong with the ones that are left out. Kept for 30 days. Needs permission
     * pricing.price-list.edit.
     */
    public function __invoke(string $price_file, ListPriceFileRowsRequest $request, PriceFileAccess $access, ListPriceFileRows $list): AnonymousResourceCollection
    {
        $show = $request->validated('show');

        return PriceFileRowResource::collection($list($access->find($price_file), is_string($show) ? $show : null, (int) ($request->validated('per_page') ?? 20)));
    }
}
