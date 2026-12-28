<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\AskForApproval;
use App\Modules\Inventory\Application\PurchaseOrders\ShowPurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders\OrderVersionRequest;
use App\Modules\Inventory\Http\Resources\PurchaseOrderDetailResource;

/**
 * @tags Purchase orders
 */
final class AskForApprovalController
{
    /**
     * Ask for an approval.
     *
     * For an order above approval_above_paise. It stays a draft until somebody with the permission to approve sends it. 409:
     * PURCHASE_ORDER_NOT_READY with problems, PURCHASE_ORDER_NEEDS_NO_APPROVAL. Needs permission inventory.purchase-orders.edit.
     */
    public function __invoke(PurchaseOrder $purchase_order, OrderVersionRequest $request, AskForApproval $ask, ShowPurchaseOrder $show): PurchaseOrderDetailResource
    {
        return new PurchaseOrderDetailResource($show($ask($purchase_order->id, $request->version())));
    }
}
