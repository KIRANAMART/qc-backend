<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests;

use App\Modules\Catalog\Application\Listings\CurrentShop;
use App\Modules\Catalog\Application\VendorRequests\ListVendorRequests;
use App\Modules\Catalog\Http\Requests\Vendor\ProductRequests\ListOwnProductRequestsRequest;
use App\Modules\Catalog\Http\Resources\Vendor\OwnProductRequestListItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags My product requests
 */
final class ListOwnProductRequestsController
{
    /**
     * List my product requests.
     *
     * Newest first, 20 per page (max 100). meta.status_counts has the numbers for the tabs, whatever the filters are.
     * Needs permission listings.view.
     */
    public function __invoke(ListOwnProductRequestsRequest $request, CurrentShop $shop, ListVendorRequests $list): AnonymousResourceCollection
    {
        $page = $list($shop->get(), $request->filters());

        return OwnProductRequestListItemResource::collection($page->rows)->additional(['meta' => ['status_counts' => $page->statusCounts]]);
    }
}
