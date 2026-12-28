<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\ShowPurchaseOrder;
use App\Modules\Inventory\Application\PurchaseOrders\UpdatePurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders\UpdatePurchaseOrderRequest;
use App\Modules\Inventory\Http\Resources\PurchaseOrderDetailResource;

/**
 * @tags Purchase orders
 */
final class UpdatePurchaseOrderController
{
    /**
     * Change a draft.
     *
     * The whole form with all lines; the store stays. It takes back a request for an approval. 409: PURCHASE_ORDER_NOT_DRAFT,
     * PURCHASE_ORDER_VERSION_CONFLICT. Needs permission inventory.purchase-orders.edit.
     */
    public function __invoke(PurchaseOrder $purchase_order, UpdatePurchaseOrderRequest $request, UpdatePurchaseOrder $update, ShowPurchaseOrder $show): PurchaseOrderDetailResource
    {
        return new PurchaseOrderDetailResource($show($update($purchase_order->id, $request->form(), $request->version())));
    }
}
