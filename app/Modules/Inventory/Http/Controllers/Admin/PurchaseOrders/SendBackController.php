<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\SendBack;
use App\Modules\Inventory\Application\PurchaseOrders\ShowPurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders\OrderReasonRequest;
use App\Modules\Inventory\Http\Resources\PurchaseOrderDetailResource;

/**
 * @tags Purchase orders
 */
final class SendBackController
{
    /**
     * Send a draft back.
     *
     * Instead of approving it: whoever made the order reads the reason and changes it. 409 PURCHASE_ORDER_NOT_WAITING. Needs
     * permission inventory.purchase-orders.approve.
     */
    public function __invoke(PurchaseOrder $purchase_order, OrderReasonRequest $request, SendBack $back, ShowPurchaseOrder $show): PurchaseOrderDetailResource
    {
        return new PurchaseOrderDetailResource($show($back($purchase_order->id, $request->reason())));
    }
}
