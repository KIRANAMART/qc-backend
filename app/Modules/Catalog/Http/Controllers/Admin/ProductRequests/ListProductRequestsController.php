<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\ProductRequests;

use App\Modules\Catalog\Application\ProductRequests\ListProductRequests;
use App\Modules\Catalog\Http\Requests\Admin\ProductRequests\ListProductRequestsRequest;
use App\Modules\Catalog\Http\Resources\ProductRequestListItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Product requests
 */
final class ListProductRequestsController
{
    /**
     * List product requests of vendors.
     *
     * Products vendors could not find in the catalog. meta.status_counts has the numbers for the tabs, whatever the
     * filters are. Needs permission catalog.approvals.view.
     */
    public function __invoke(ListProductRequestsRequest $request, ListProductRequests $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return ProductRequestListItemResource::collection($page->rows)->additional(['meta' => ['status_counts' => $page->statusCounts]]);
    }
}
