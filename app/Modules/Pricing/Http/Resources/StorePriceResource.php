<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Application\Prices\StorePriceView;
use App\Modules\Pricing\Domain\DecidePrice;
use App\Modules\Pricing\Domain\PriceMath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The price of a pack size in one store.
 *
 * @property StorePriceView $resource
 */
class StorePriceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$packSize, $row, $byRule] = [$this->resource->packSize, $this->resource->row, $this->resource->byRule];
        $oldMrp = $packSize->mrpPaise === null ? null : DecidePrice::oldMrp($row, $packSize->mrpPaise);

        return [
            /** @var array{id: string, code: string, name: string, city: string} */
            'store' => ['id' => $this->resource->store->id, 'code' => $this->resource->store->code, 'name' => $this->resource->store->name, 'city' => $this->resource->store->cityName],
            /** @var int|null With GST. Null = no price, so not on sale in this store. */
            'price_paise' => $row?->price_paise,
            /** @var int|null Rounded down. */
            'percent_off' => $row?->price_paise === null || $row->mrp_paise === null ? null : PriceMath::percentOff($row->price_paise, $row->mrp_paise),
            /** @var 'hand'|'rule'|'brand'|null Where the price comes from. brand: sold at MRP only. */
            'set_by' => $row?->origin?->value,
            /** @var array{price_paise: int, rule_id: string|null, rule_name: string|null}|null What the brand or the rules give, also when the price is set by hand. Null = no rule fits. */
            'by_rule' => $byRule === null ? null : ['price_paise' => (int) $byRule->pricePaise, 'rule_id' => $byRule->rule?->id, 'rule_name' => $byRule->rule?->name],
            /** @var int|null Set while packs with this lower printed MRP may still be on the shelf: rules stay below it. End it with new-packs-only. */
            'old_mrp_paise' => $oldMrp,
            /** @var int|null Lowest price the brand allows. */
            'lowest_price_paise' => $packSize->mrpPaise === null ? null : PriceMath::lowest($oldMrp ?? $packSize->mrpPaise, $packSize->maxDiscountPercent),
            /** @var int|null Buying cost with GST. */
            'cost_paise' => $row?->cost_paise,
            'below_cost' => $row !== null && $row->isBelowCost(),
            /** @var string|null */
            'price_since' => $row?->started_at?->toIso8601String(),
            /** @var string|null */
            'changed_at' => $row?->updated_at?->toIso8601String(),
            /** @var string|null Null = the system. */
            'changed_by_name' => $row?->updated_by_name,
            /** @var int Send it back with a change. 0 = nothing saved yet. */
            'version' => $row === null ? 0 : $row->version,
        ];
    }
}
