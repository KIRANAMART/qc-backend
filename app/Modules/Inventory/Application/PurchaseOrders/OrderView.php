<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** A purchase order with its names and sums. */
final readonly class OrderView
{
    public function __construct(
        public PurchaseOrder $order,
        public DarkStoreSummary $store,
        public int $products,
        public int $pieces,
        public int $receivedPieces,
    ) {}
}
