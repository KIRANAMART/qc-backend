<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Inventory\Domain\Models\StockMovement;

final readonly class VendorMovement
{
    /** The column of the sort order: Laravel reads the cursor of the next page from it. */
    public int $seq;

    /** @param  string|null  $storeName  null at an own location of the vendor */
    public function __construct(
        public StockMovement $movement,
        public ?string $storeName,
    ) {
        $this->seq = $movement->seq;
    }

    /** Our own staff work in our stores; vendors see that it was us, not who. */
    public function byUs(): bool
    {
        return $this->movement->store_id !== null;
    }
}
