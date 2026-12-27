<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Domain\DecidePrice;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Domain\PriceMath;

/** The limits of a price that staff type in, copy or send in a file: MRP, "MRP only" brands and the largest discount of a brand. */
final class CheckTypedPrice
{
    /**
     * @return int|null the lower MRP of old packs that still counts with this price
     *
     * @throws PricingException
     */
    public function __invoke(PackSize $packSize, ?StorePrice $row, int $pricePaise): ?int
    {
        $mrp = $packSize->mrpPaise ?? throw PricingException::noMrp();
        if ($packSize->soldAtMrpOnly()) {
            throw PricingException::mrpOnly($packSize);
        }
        if ($pricePaise > $mrp) {
            throw PricingException::aboveMrp($mrp);
        }
        $oldMrp = DecidePrice::oldMrp($row, $mrp);
        if ($oldMrp !== null && $pricePaise > $oldMrp) {
            // Whoever types more than the old MRP says that only new packs are left.
            $oldMrp = null;
        }
        $lowest = PriceMath::lowest($oldMrp ?? $mrp, $packSize->maxDiscountPercent);
        if ($pricePaise < $lowest) {
            throw PricingException::belowLimit("{$packSize->brandName} allows", (int) $packSize->maxDiscountPercent, $lowest);
        }

        return $oldMrp;
    }
}
