<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Catalog\Contracts\Masters\NamesCatalogMasters;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;

/** Names of the category, brand, city and store of rules. */
final class RuleNames
{
    public function __construct(
        private readonly NamesCatalogMasters $masters,
        private readonly FindsDarkStores $stores,
        private readonly FindsCities $cities,
    ) {}

    /**
     * @param  iterable<PriceRule>  $rules
     * @return array<string, array{target: string|null, scope: string|null}> rule id => names; null = gone, or "all"
     */
    public function of(iterable $rules): array
    {
        $ids = ['category' => [], 'brand' => [], 'city' => []];
        foreach ($rules as $rule) {
            $ids[$rule->applies_to->value][] = (string) $rule->target_id;
            $ids[$rule->scope_type->value][] = (string) $rule->scope_id;
        }
        $targets = $this->masters->categories($ids['category']) + $this->masters->brands($ids['brand']);
        $cities = $this->cities->byIds($ids['city']);
        $stores = $this->stores->all();
        $names = [];
        foreach ($rules as $rule) {
            $names[(string) $rule->id] = [
                'target' => $targets[$rule->target_id ?? ''] ?? null,
                'scope' => match ($rule->scope_type) {
                    RuleScope::All => null,
                    RuleScope::City => ($cities[$rule->scope_id] ?? null)?->name,
                    RuleScope::Store => ($stores[$rule->scope_id] ?? null)?->label(),
                },
            ];
        }

        return $names;
    }
}
