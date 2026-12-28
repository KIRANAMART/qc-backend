<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\CopyPurchaseOrder;
use App\Modules\Inventory\Application\PurchaseOrders\ShowPurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders\CopyPurchaseOrderRequest;
use App\Modules\Inventory\Http\Resources\PurchaseOrderDetailResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Purchase orders
 */
final class CopyPurchaseOrderController
{
    /**
     * Copy a purchase order.
     *
     * A new draft with the same supplier, store, products and prices. What can't be ordered any more is left out. Needs permission
     * inventory.purchase-orders.create.
     *
     * @status 201
     */
    public function __invoke(PurchaseOrder $purchase_order, CopyPurchaseOrderRequest $request, CopyPurchaseOrder $copy, ShowPurchaseOrder $show): JsonResponse
    {
        return (new PurchaseOrderDetailResource($show($copy($purchase_order, $request->idempotencyKey()))))->response()->setStatusCode(201);
    }
}
