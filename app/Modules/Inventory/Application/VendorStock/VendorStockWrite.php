<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Inventory\Domain\Models\StockItem;

/** What changes at one locked stock item of a vendor. */
final readonly class VendorStockWrite
{
    /**
     * @param  int|null  $onHand  the new number, null = it stays
     * @param  bool|null  $soldOut  the new place of the switch, null = it stays
     */
    public function __construct(
        public StockItem $item,
        public ?int $onHand = null,
        public ?bool $soldOut = null,
    ) {}
}
