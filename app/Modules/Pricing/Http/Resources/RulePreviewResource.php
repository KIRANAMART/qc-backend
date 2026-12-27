<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Application\Prices\StorePriceWrite;
use App\Modules\Pricing\Application\Rules\RulePreview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a rule would do. Nothing is saved.
 *
 * @property RulePreview $resource
 */
final class RulePreviewResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            // Prices of the rule, one per pack size and store.
            'prices' => $this->resource->prices,
            'go_up' => $this->resource->up,
            'go_down' => $this->resource->down,
            // Without a price until now, so they can go on sale.
            'first_prices' => $this->resource->first,
            // Left alone.
            'set_by_hand' => $this->resource->byHand,
            'below_cost' => $this->resource->belowCost,
            // Buying cost not known, so they get the MRP.
            'without_cost' => $this->resource->withoutCost,
            // Without another rule: they keep today's price as set by hand.
            'without_rule' => $this->resource->withoutRule,
            /** @var list<string> Names of the rules that take over. */
            'followed_by' => array_values($this->resource->followedBy),
            /** @var list<array{product: string, store: string, mrp_paise: int, old_price_paise: int|null, new_price_paise: int}> Up to 3. */
            'examples' => array_map(fn (StorePriceWrite $write): array => [
                'product' => $write->packSize->label(), 'store' => $write->store->label(), 'mrp_paise' => (int) $write->packSize->mrpPaise,
                'old_price_paise' => $write->row?->price_paise, 'new_price_paise' => (int) $write->decision->pricePaise,
            ], $this->resource->examples),
        ];
    }
}
