<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\SendPurchaseOrder;
use App\Modules\Inventory\Application\PurchaseOrders\ShowPurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders\SendPurchaseOrderRequest;
use App\Modules\Inventory\Http\Resources\PurchaseOrderDetailResource;

/**
 * @tags Purchase orders
 */
final class SendPurchaseOrderController
{
    /**
     * Send a purchase order.
     *
     * By email with the PDF, or you sent it yourself. After it the order can't be changed. Above approval_above_paise it needs the
     * permission inventory.purchase-orders.approve too, else 403 PURCHASE_ORDER_NEEDS_APPROVAL; sending is the approval. 409:
     * PURCHASE_ORDER_NOT_READY with problems, PURCHASE_ORDER_NOT_DRAFT, PURCHASE_ORDER_VERSION_CONFLICT. 502
     * PURCHASE_ORDER_EMAIL_FAILED: it is still a draft. Needs permission inventory.purchase-orders.edit.
     */
    public function __invoke(PurchaseOrder $purchase_order, SendPurchaseOrderRequest $request, SendPurchaseOrder $send, ShowPurchaseOrder $show): PurchaseOrderDetailResource
    {
        return new PurchaseOrderDetailResource($show($send($purchase_order->id, $request->version(), $request->byEmail())));
    }
}
