<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;

/** POST .../purchase-orders/{purchase_order}/cancel: as long as nothing came. A supplier that got the order by email gets one more. */
final class CancelPurchaseOrder
{
    public function __construct(
        private readonly EndOrder $end,
        private readonly EmailsPurchaseOrders $email,
    ) {}

    public function __invoke(string $id, string $reason): PurchaseOrder
    {
        return DB::transaction(function () use ($id, $reason): PurchaseOrder {
            $order = ($this->end)($id, PurchaseOrderStatus::Cancelled, $reason);
            if ($order->sent_to_email !== null) {
                $this->email->cancelled($order, $order->sent_to_email);
            }

            return $order;
        });
    }
}
