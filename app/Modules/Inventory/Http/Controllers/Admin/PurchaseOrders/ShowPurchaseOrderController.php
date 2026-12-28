<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\ShowPurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Http\Resources\PurchaseOrderDetailResource;

/**
 * @tags Purchase orders
 */
final class ShowPurchaseOrderController
{
    /**
     * Show a purchase order.
     *
     * Also by number: purchase-orders/PO-000046. Needs permission inventory.purchase-orders.view.
     */
    public function __invoke(PurchaseOrder $purchase_order, ShowPurchaseOrder $show): PurchaseOrderDetailResource
    {
        return new PurchaseOrderDetailResource($show($purchase_order));
    }
}
