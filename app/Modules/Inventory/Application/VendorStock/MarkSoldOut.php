<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use Illuminate\Support\Facades\DB;

/** POST /vendor/v1/inventory/stock/{listing}/mark-sold-out and /sell-again. Doing it twice changes nothing. */
final class MarkSoldOut
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly LockVendorListings $lock,
        private readonly WriteVendorStock $write,
    ) {}

    public function __invoke(string $listingId, bool $soldOut): void
    {
        [$shop, $by] = [$this->vendor->shopThatCounts(), $this->vendor->actor()];
        DB::transaction(function () use ($shop, $by, $listingId, $soldOut): void {
            $item = $this->lock->one($shop, $listingId)->item;
            if ($item->counted_at === null) {
                throw VendorStockException::notCounted();
            }
            ($this->write)([new VendorStockWrite($item, soldOut: $soldOut)], $by);
        });
    }
}
