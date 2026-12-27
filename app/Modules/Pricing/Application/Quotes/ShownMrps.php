<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Quotes;

use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Pricing\Domain\Models\StorePrice;

final readonly class ShownMrps
{
    /** @param  array<string, PackSize>  $packSizes  by id */
    public function __construct(
        private array $packSizes,
        private PriceRows $rows,
    ) {}

    /** Null for loose items: what staff save there is only a limit for us. */
    public function of(Offer $offer): ?int
    {
        $packSize = $this->packSizes[$offer->packSizeId] ?? null;
        if ($packSize === null || $packSize->loose || $packSize->mrpPaise === null) {
            return null;
        }
        $row = $this->rows->of($offer);
        // A vendor's own MRP is the one of the day the price was set.
        $onOldPacks = $row instanceof StorePrice ? $row->old_mrp_paise : $row?->mrp_paise;

        return min($packSize->mrpPaise, $onOldPacks ?? $packSize->mrpPaise);
    }
}
