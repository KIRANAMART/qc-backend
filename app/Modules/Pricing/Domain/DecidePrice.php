<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Pricing\Domain\Enums\PriceOrigin;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/**
 * The only place that says what our own store asks for a pack size. Never above the MRP, or above the lower MRP on packs
 * that are still on the shelf; never below what the brand allows.
 */
final class DecidePrice
{
    /** The price as it follows from the catalog and the rules. One set by hand stays, inside the limits. */
    public static function now(PackSize $packSize, DarkStoreSummary $store, ?StorePrice $row, RuleBook $rules): PriceDecision
    {
        $mrp = $packSize->mrpPaise;
        if ($mrp === null) {
            return new PriceDecision($row?->price_paise, $row?->origin, null, $row?->old_mrp_paise);
        }
        $oldMrp = self::oldMrp($row, $mrp);
        if ($row?->origin === PriceOrigin::Hand && ! $packSize->soldAtMrpOnly()) {
            return new PriceDecision(self::within((int) $row->price_paise, $packSize, $oldMrp ?? $mrp), PriceOrigin::Hand, null, $oldMrp);
        }

        // A rule that is gone leaves its last price behind, else the product would go off sale.
        return self::byRule($packSize, $store, $row?->cost_paise, $oldMrp, $rules)
            ?? ($row?->price_paise === null
                ? new PriceDecision(null, null, null, null)
                : new PriceDecision(self::within($row->price_paise, $packSize, $oldMrp ?? $mrp), PriceOrigin::Hand, null, $oldMrp));
    }

    /** What the brand or the rules give, whatever was typed in. Null without a rule. The pack size must have an MRP. */
    public static function byRule(PackSize $packSize, DarkStoreSummary $store, ?int $costPaise, ?int $oldMrp, RuleBook $rules): ?PriceDecision
    {
        $mrp = $oldMrp ?? (int) $packSize->mrpPaise;
        if ($packSize->soldAtMrpOnly()) {
            return new PriceDecision($mrp, PriceOrigin::Brand, null, $oldMrp);
        }
        $rule = $rules->find($packSize, $store);

        return $rule === null ? null : new PriceDecision(
            self::within(PriceMath::byRule($rule->method, $rule->percent_bps, $rule->rounding, $costPaise, $mrp), $packSize, $mrp),
            PriceOrigin::Rule, $rule, $oldMrp,
        );
    }

    /** The lower MRP that still counts, now that the catalog says $mrp. */
    public static function oldMrp(?StorePrice $row, int $mrp): ?int
    {
        if ($row === null || $row->price_paise === null || $row->mrp_paise === null) {
            return null;
        }
        $lowest = min($row->old_mrp_paise ?? $row->mrp_paise, $row->mrp_paise);

        return $lowest < $mrp ? $lowest : null;
    }

    private static function within(int $price, PackSize $packSize, int $mrp): int
    {
        return min($mrp, max($price, PriceMath::lowest($mrp, $packSize->maxDiscountPercent)));
    }
}
