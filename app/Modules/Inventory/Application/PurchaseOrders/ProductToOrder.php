<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Inventory\Domain\Models\StockItem;

/** A product that can go on an order, with what helps to fill in the line. */
final readonly class ProductToOrder
{
    /**
     * @param  array{thumb: string, card: string, full: string}|null  $picture
     * @param  float  $gstRate  0 for a supplier without GSTIN
     * @param  int|null  $suggestedPieces  null = no reorder level
     * @param  int|null  $pricePaise  to start with: the last price of this supplier, else the buying cost of the store; without GST
     * @param  LastPrice|null  $lastBought  from any supplier
     */
    public function __construct(
        public PackSize $packSize,
        public ?array $picture,
        public float $gstRate,
        public ?StockItem $stock,
        public int $onOrder,
        public ?int $suggestedPieces,
        public ?int $pricePaise,
        public ?LastPrice $lastBought,
        public bool $supplierSellsIt,
    ) {}
}
