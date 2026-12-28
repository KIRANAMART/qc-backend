<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Domain\Models\PurchaseOrder;

interface DrawsPurchaseOrders
{
    /** The order for the supplier, as the bytes of a PDF. */
    public function pdf(PurchaseOrder $order): string;
}
