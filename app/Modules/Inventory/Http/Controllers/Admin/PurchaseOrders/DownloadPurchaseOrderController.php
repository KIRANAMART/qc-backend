<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\DrawsPurchaseOrders;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use Illuminate\Http\Response;

/**
 * @tags Purchase orders
 */
final class DownloadPurchaseOrderController
{
    /**
     * Download a purchase order.
     *
     * The PDF the supplier gets. That of a draft says so. Needs permission inventory.purchase-orders.view.
     */
    public function __invoke(PurchaseOrder $purchase_order, DrawsPurchaseOrders $draw): Response
    {
        return new Response($draw->pdf($purchase_order), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename=\"{$purchase_order->displayNumber()}.pdf\"", 'Cache-Control' => 'private, no-store',
        ]);
    }
}
