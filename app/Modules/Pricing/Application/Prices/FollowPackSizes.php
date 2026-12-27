<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\FollowsPackSizes;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\VendorPrices\SyncVendorPrices;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;

/** The catalog changed: no price may stay above a lower MRP, not even for a moment, so this is part of the same save. */
final class FollowPackSizes implements FollowsPackSizes
{
    public function __construct(
        private readonly FindsDarkStores $stores,
        private readonly RecalculatePrices $recalculate,
        private readonly UpdatePrices $update,
        private readonly SyncVendorPrices $vendors,
        private readonly CurrentStaffMember $staff,
    ) {}

    public function packSizesChanged(array $packSizeIds): void
    {
        $by = new Author(PriceSource::Mrp, $this->staff->id(), $this->staff->name());
        // Up to here it is one product, and its MRP may be lower. More is a brand or category, which leaves the MRP alone.
        if (count($packSizeIds) <= (int) config('pricing.pack_sizes_at_once')) {
            $this->vendors->packSizes($packSizeIds, $by);
            ($this->recalculate)($this->stores->all(), $packSizeIds, $by);

            return;
        }
        ($this->update)($this->stores->all(), $packSizeIds, 'Brand or category changed', $by);
    }
}
