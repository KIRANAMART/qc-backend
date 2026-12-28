<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\CreatePurchaseOrder;
use App\Modules\Inventory\Application\PurchaseOrders\ShowPurchaseOrder;
use App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders\CreatePurchaseOrderRequest;
use App\Modules\Inventory\Http\Resources\PurchaseOrderDetailResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Purchase orders
 */
final class CreatePurchaseOrderController
{
    /**
     * Create a purchase order.
     *
     * A draft: nothing goes to the supplier yet. Prices are without GST; GST comes from the tax class of the product, and is 0 for a
     * supplier without GSTIN. 409 IDEMPOTENCY_KEY_REUSED. Needs permission inventory.purchase-orders.create.
     *
     * @status 201
     */
    public function __invoke(CreatePurchaseOrderRequest $request, CreatePurchaseOrder $create, ShowPurchaseOrder $show): JsonResponse
    {
        return (new PurchaseOrderDetailResource($show($create($request->storeId(), $request->form(), $request->idempotencyKey()))))->response()->setStatusCode(201);
    }
}
