<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

use InvalidArgumentException;

/** Pieces of one pack size from one seller, as the offer of the catalog names it (Catalog\Contracts\Listings\Offer). */
final readonly class StockLine
{
    /**
     * @param  string|null  $listingId  null = our own goods
     * @param  string|null  $storeId  our store the goods lie in; null = at the vendor's own location
     * @param  int  $quantity  0 only for PackStock: nothing of it was there
     */
    public function __construct(
        public string $packSizeId,
        public ?string $listingId,
        public ?string $storeId,
        public int $quantity,
    ) {
        if ($quantity < 0 || ($listingId === null && $storeId === null)) {
            throw new InvalidArgumentException('Pieces are never below 0, and our own goods are always in one of our stores.');
        }
    }

    /** The same goods have the same key, whatever the quantity. */
    public function key(): string
    {
        return "{$this->packSizeId}|{$this->listingId}|{$this->storeId}";
    }
}
