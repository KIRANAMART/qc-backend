<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

/** What we paid for a piece the last time, without GST. */
final readonly class LastPrice
{
    /** @param  string  $sentOn  Y-m-d */
    public function __construct(
        public int $paise,
        public string $supplierId,
        public string $supplierName,
        public string $sentOn,
    ) {}
}
