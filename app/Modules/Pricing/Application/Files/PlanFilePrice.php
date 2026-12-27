<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Pricing\Application\Prices\CheckTypedPrice;
use App\Modules\Pricing\Application\Prices\StorePriceWrite;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Domain\DecidePrice;
use App\Modules\Pricing\Domain\Enums\PriceOrigin;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Domain\PriceDecision;
use App\Modules\Pricing\Domain\RuleBook;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** What a line of a file gives in one store. The check and the real save ask the same code. */
final class PlanFilePrice
{
    public function __construct(private readonly CheckTypedPrice $check) {}

    /**
     * @param  int|null  $pricePaise  null = no new price
     * @param  int|null  $costPaise  null = no new buying cost
     *
     * @throws PricingException
     */
    public function __invoke(DarkStoreSummary $store, PackSize $packSize, ?StorePrice $row, RuleBook $rules, ?int $pricePaise, bool $toRule, ?int $costPaise): StorePriceWrite
    {
        $cost = $costPaise ?? $row?->cost_paise;
        if ($toRule) {
            $decision = $packSize->mrpPaise === null ? throw PricingException::noMrp()
                : DecidePrice::byRule($packSize, $store, $cost, DecidePrice::oldMrp($row, $packSize->mrpPaise), $rules) ?? throw PricingException::withoutRule();
        } elseif ($pricePaise !== null && ! ($packSize->soldAtMrpOnly() && $pricePaise === $row?->price_paise)) {
            $decision = new PriceDecision($pricePaise, PriceOrigin::Hand, null, ($this->check)($packSize, $row, $pricePaise));
            if ($pricePaise === $row?->price_paise) {
                // Our download has every price in it: one nobody touched must not turn into "set by hand".
                $decision = DecidePrice::now($packSize, $store, (clone $row)->fill(['cost_paise' => $cost]), $rules);
            }
        } else {
            $decision = DecidePrice::now($packSize, $store, ($row === null ? new StorePrice : clone $row)->fill(['cost_paise' => $cost]), $rules);
        }

        return new StorePriceWrite($store, $packSize, $row, $decision, $cost);
    }
}
