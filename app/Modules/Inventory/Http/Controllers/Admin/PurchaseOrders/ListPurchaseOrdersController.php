<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\ListPurchaseOrders;
use App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders\ListPurchaseOrdersRequest;
use App\Modules\Inventory\Http\Resources\PurchaseOrderResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Purchase orders
 */
final class ListPurchaseOrdersController
{
    /**
     * List purchase orders.
     *
     * Newest first, 20 per page (max 100); to_approve and late: the longest waiting first. meta.counts has a number for every tab.
     * Only your cities and stores. Needs permission inventory.purchase-orders.view.
     */
    public function __invoke(ListPurchaseOrdersRequest $request, ListPurchaseOrders $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return PurchaseOrderResource::collection($page->rows->withPath($request->url())->withQueryString())->additional(['meta' => ['counts' => $page->counts]]);
    }
}
