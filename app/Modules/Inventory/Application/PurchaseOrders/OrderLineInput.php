<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

/** A line as staff typed it. */
final readonly class OrderLineInput
{
    /** @param  int  $pricePaise  of one piece, without GST */
    public function __construct(
        public string $packSizeId,
        public int $pieces,
        public int $pricePaise,
    ) {}
}
