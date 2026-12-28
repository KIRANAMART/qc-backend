<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\Listings\ListingState;
use App\Modules\Inventory\Domain\Models\StockItem;

/** A product at an own location of the vendor that nobody else can change until the transaction ends. */
final readonly class LockedListing
{
    public function __construct(
        public ListingState $listing,
        public StockItem $item,
    ) {}

    /** @throws VendorStockException */
    public function mustNotBeStopped(): self
    {
        return $this->listing->stoppedBecause === null ? $this : throw VendorStockException::stopped($this->listing->stoppedBecause);
    }
}
