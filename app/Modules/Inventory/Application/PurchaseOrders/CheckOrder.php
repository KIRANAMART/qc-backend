<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrderLine;

/** Is a draft ready to go out? A draft can be weeks old, so products, GST and MRP are looked at again. */
final class CheckOrder
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly PlanLines $plan,
        private readonly WriteOrder $write,
    ) {}

    /** Inside a transaction. Saves the lines with the names and GST of today. */
    public function refresh(PurchaseOrder $order): void
    {
        $problems = [];
        $supplier = CheckSupplier::problem($order->supplier, $this->stores->one($order->store_id));
        if ($supplier !== null) {
            $problems['supplier_id'] = $supplier;
        }
        if ($order->expected_on < IndianDay::today()) {
            $problems['expected_on'] = 'The day of the delivery is over. Pick another one.';
        }
        $lines = array_values($order->lines->map(fn (PurchaseOrderLine $line): OrderLineInput => new OrderLineInput($line->pack_size_id, $line->pieces, $line->price_paise))->all());
        if ($lines === []) {
            $problems['lines'] = 'Add at least one product.';
        }
        $plan = ($this->plan)($order->supplier, $lines);
        $problems += $plan->problems;
        if ($problems !== []) {
            throw PurchaseException::notReady($problems);
        }
        $this->write->lines($order, $plan);
        $order->save();
    }
}
