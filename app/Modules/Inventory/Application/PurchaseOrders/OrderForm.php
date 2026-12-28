<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

/** The form of a purchase order. */
final readonly class OrderForm
{
    /**
     * @param  string|null  $expectedOn  Y-m-d, null = today and the days the supplier needs
     * @param  list<OrderLineInput>  $lines  each pack size once
     */
    public function __construct(
        public string $supplierId,
        public ?string $expectedOn,
        public ?string $note,
        public array $lines,
    ) {}
}
