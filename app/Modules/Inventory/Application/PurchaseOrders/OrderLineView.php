<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Inventory\Domain\Models\PurchaseOrderLine;

final readonly class OrderLineView
{
    /**
     * @param  array{thumb: string, card: string, full: string}|null  $picture
     * @param  LastPrice|null  $lastPrice  of the same supplier, before this order
     */
    public function __construct(
        public PurchaseOrderLine $line,
        public ?PackSize $packSize,
        public ?array $picture,
        public ?LastPrice $lastPrice,
    ) {}

    /** More than 10% away from the last price. */
    public function isUnusual(): bool
    {
        return $this->lastPrice !== null
            && abs($this->line->price_paise - $this->lastPrice->paise) * 100 > $this->lastPrice->paise * (int) config('inventory.purchase_orders.unusual_price_percent');
    }
}
