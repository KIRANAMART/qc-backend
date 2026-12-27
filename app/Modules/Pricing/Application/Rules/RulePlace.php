<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Enums\RuleTarget;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;

/** Which prices a rule can touch. */
final class RulePlace
{
    public function __construct(
        private readonly FindsDarkStores $stores,
        private readonly FindsPackSizes $packSizes,
    ) {}

    /** @return array<string, DarkStoreSummary> */
    public function stores(PriceRule ...$rules): array
    {
        return array_filter($this->stores->all(), fn (DarkStoreSummary $store): bool => array_any($rules, fn (PriceRule $rule): bool => match ($rule->scope_type) {
            RuleScope::All => true,
            RuleScope::City => $rule->scope_id === $store->cityId,
            RuleScope::Store => $rule->scope_id === $store->id,
        }));
    }

    /** @return list<string> what is on sale now, and what has a price of the rule from before */
    public function packSizeIds(PriceRule ...$rules): array
    {
        $ids = [];
        foreach ($rules as $rule) {
            $ids[] = $this->packSizes->search(new PackSizeSearch(
                categoryId: $rule->applies_to === RuleTarget::Category ? $rule->target_id : null,
                brandId: $rule->applies_to === RuleTarget::Brand ? $rule->target_id : null,
            ));
            $ids[] = ! $rule->exists ? [] : StorePrice::query()->where('rule_id', $rule->id)->distinct()->pluck('pack_size_id')->all();
        }

        return array_values(array_unique(array_merge(...$ids)));
    }
}
