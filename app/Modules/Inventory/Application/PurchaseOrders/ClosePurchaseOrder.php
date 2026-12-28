<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;

/** POST .../purchase-orders/{purchase_order}/close: the rest does not come any more. */
final class ClosePurchaseOrder
{
    public function __construct(private readonly EndOrder $end) {}

    public function __invoke(string $id, string $reason): PurchaseOrder
    {
        return DB::transaction(fn (): PurchaseOrder => ($this->end)($id, PurchaseOrderStatus::Closed, $reason));
    }
}
