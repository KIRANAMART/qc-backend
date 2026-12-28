<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

/** A supplier with how well it delivers. */
final readonly class SupplierDetail
{
    /**
     * @param  int|null  $cameInPercent  of the ordered pieces, orders that ended in the last 90 days; null = none
     * @param  int  $lateDeliveries  receipts of the last 90 days after the day we expected them
     * @param  list<array{pack_size_id: string, product: string, sku: string, price_paise: int, price_before_paise: int|null, bought_on: string}>  $products  bought last, newest first
     */
    public function __construct(
        public SupplierView $view,
        public ?int $cameInPercent,
        public int $lateDeliveries,
        public array $products,
    ) {}
}
