<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\FindProductsToOrder;
use App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders\FindProductsRequest;
use App\Modules\Inventory\Http\Resources\ProductToOrderResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Purchase orders
 */
final class FindProductsController
{
    /**
     * Find products to order.
     *
     * By name, or the ones picked on the low stock page, with stock, GST and a price to start with. Needs permission
     * inventory.purchase-orders.create.
     */
    public function __invoke(FindProductsRequest $request, FindProductsToOrder $find): AnonymousResourceCollection
    {
        return ProductToOrderResource::collection($find($request->storeId(), $request->supplierId(), $request->packSizeIds(), $request->words()));
    }
}
