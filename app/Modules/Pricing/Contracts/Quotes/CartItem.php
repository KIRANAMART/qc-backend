<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

use InvalidArgumentException;

final readonly class CartItem
{
    /**
     * @param  string|null  $listingId  the seller, as in Catalog\Contracts\Listings\Offer: null = we sell it ourselves
     * @param  int|null  $seenPricePaise  price of one piece that the customer saw last or said yes to; null = don't compare
     */
    public function __construct(
        public string $packSizeId,
        public ?string $listingId,
        public int $quantity,
        public ?int $seenPricePaise = null,
    ) {
        if ($quantity < 1) {
            throw new InvalidArgumentException('The quantity must be at least 1.');
        }
    }

    public function key(): string
    {
        return "{$this->packSizeId}.{$this->listingId}";
    }
}
