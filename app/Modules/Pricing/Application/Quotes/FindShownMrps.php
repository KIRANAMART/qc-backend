<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Quotes;

use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;

/** The MRP next to a price. After a higher MRP the old one counts as long as old packs may be on the shelf, so we never promise too much. */
final class FindShownMrps
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly FindPriceRows $rows,
    ) {}

    /** @param  list<Offer>  $offers */
    public function __invoke(array $offers, ?PriceRows $rows = null): ShownMrps
    {
        return new ShownMrps(
            $this->packSizes->byIds(array_values(array_unique(array_map(fn (Offer $offer): string => $offer->packSizeId, $offers)))),
            $rows ?? ($this->rows)($offers),
        );
    }
}
