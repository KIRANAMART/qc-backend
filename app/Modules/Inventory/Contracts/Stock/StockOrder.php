<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

/** An order that is being placed. All values come from the server, never from the app. */
final readonly class StockOrder
{
    /**
     * @param  string  $orderId  a ULID
     * @param  string  $orderNumber  what staff and vendors see next to reserved pieces and in the ledger
     * @param  non-empty-list<StockLine>  $lines  the same goods twice are added up
     */
    public function __construct(
        public string $orderId,
        public string $orderNumber,
        public string $customerId,
        public array $lines,
    ) {}
}
