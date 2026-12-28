<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

use DateTimeImmutable;

/** The pieces of an order are kept for it. */
final readonly class StockReservation
{
    public function __construct(
        public string $orderId,
        /** Show "pay until" from this. Null = the order is confirmed, so they are kept until it is packed. */
        public ?DateTimeImmutable $expiresAt,
    ) {}
}
