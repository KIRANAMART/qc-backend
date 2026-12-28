<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\PurchaseOrderEvent;

/** The page of a purchase order. */
final readonly class OrderDetail
{
    /**
     * @param  list<OrderLineView>  $lines
     * @param  list<PurchaseOrderEvent>  $events
     * @param  list<GoodsReceipt>  $receipts
     * @param  bool  $belowMinimum  worth less than the smallest order of the supplier
     * @param  bool  $canSend  false = it needs an approval first
     */
    public function __construct(
        public OrderView $view,
        public array $lines,
        public array $events,
        public array $receipts,
        public bool $belowMinimum,
        public bool $canSend,
    ) {}
}
