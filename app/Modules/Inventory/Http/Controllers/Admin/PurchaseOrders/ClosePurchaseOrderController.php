<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\ClosePurchaseOrder;
use App\Modules\Inventory\Application\PurchaseOrders\ShowPurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders\OrderReasonRequest;
use App\Modules\Inventory\Http\Resources\PurchaseOrderDetailResource;

/**
 * @tags Purchase orders
 */
final class ClosePurchaseOrderController
{
    /**
     * Close a purchase order.
     *
     * A part came and the rest does not come any more. 409: PURCHASE_ORDER_WRONG_STATUS, PURCHASE_ORDER_BEING_COUNTED. Needs
     * permission inventory.purchase-orders.edit.
     */
    public function __invoke(PurchaseOrder $purchase_order, OrderReasonRequest $request, ClosePurchaseOrder $close, ShowPurchaseOrder $show): PurchaseOrderDetailResource
    {
        return new PurchaseOrderDetailResource($show($close($purchase_order->id, $request->reason())));
    }
}
