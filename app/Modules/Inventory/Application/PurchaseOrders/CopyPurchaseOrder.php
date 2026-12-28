<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrderLine;

/** POST .../purchase-orders/{purchase_order}/copy: a new draft with the same supplier, store and products. What can't be ordered any more is left out. */
final class CopyPurchaseOrder
{
    public function __construct(
        private readonly PlanLines $plan,
        private readonly CreatePurchaseOrder $create,
    ) {}

    public function __invoke(PurchaseOrder $order, string $idempotencyKey): PurchaseOrder
    {
        $lines = array_values($order->lines->map(fn (PurchaseOrderLine $line): OrderLineInput => new OrderLineInput($line->pack_size_id, $line->pieces, $line->price_paise))->all());
        $wrong = array_map(fn (string $field): int => (int) explode('.', $field)[1], array_keys(($this->plan)($order->supplier, $lines)->problems));

        return ($this->create)($order->store_id, new OrderForm($order->supplier_id, null, $order->note, array_values(array_diff_key($lines, array_flip($wrong)))), $idempotencyKey);
    }
}
