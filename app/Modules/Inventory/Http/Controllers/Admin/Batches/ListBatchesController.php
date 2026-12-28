<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Batches;

use App\Modules\Inventory\Application\Batches\ListBatches;
use App\Modules\Inventory\Http\Requests\Admin\Batches\ListBatchesRequest;
use App\Modules\Inventory\Http\Resources\StockBatchResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Batches and expiry
 */
final class ListBatchesController
{
    /**
     * List batches by expiry.
     *
     * The near-expiry report: what has to be sold first comes first, 20 per page (max 100). meta.tabs has batches, pieces and value
     * at cost for soon, take_off, no_date and all. Only your cities and stores. Needs permission inventory.batches.view.
     */
    public function __invoke(ListBatchesRequest $request, ListBatches $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return StockBatchResource::collection($page->rows->withPath($request->url())->withQueryString())->additional(['meta' => ['tabs' => $page->tabs]]);
    }
}
