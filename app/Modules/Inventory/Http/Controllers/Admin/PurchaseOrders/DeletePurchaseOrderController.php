<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\DeletePurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use Illuminate\Http\Response;

/**
 * @tags Purchase orders
 */
final class DeletePurchaseOrderController
{
    /**
     * Delete a draft.
     *
     * 409 PURCHASE_ORDER_NOT_DRAFT for an order that was sent: cancel it. Needs permission inventory.purchase-orders.delete.
     */
    public function __invoke(PurchaseOrder $purchase_order, DeletePurchaseOrder $delete): Response
    {
        $delete($purchase_order->id);

        return response()->noContent();
    }
}
