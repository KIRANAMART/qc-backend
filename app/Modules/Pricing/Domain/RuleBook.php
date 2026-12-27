<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/**
 * The rules that are on, and which one wins: a brand before a category before everything, the closest category first; among
 * those one store before a city before all stores.
 */
final class RuleBook
{
    /** @var array<string, PriceRule> place => rule */
    private array $byPlace = [];

    /** @param  iterable<PriceRule>  $rules  rules that are off are skipped */
    public function __construct(iterable $rules)
    {
        foreach ($rules as $rule) {
            if ($rule->active) {
                $this->byPlace["{$rule->applies_to->value} {$rule->target_id} {$rule->scope_type->value} {$rule->scope_id}"] = $rule;
            }
        }
    }

    public function find(PackSize $packSize, DarkStoreSummary $store): ?PriceRule
    {
        $targets = $packSize->brandId === null ? [] : ["brand {$packSize->brandId}"];
        foreach ($packSize->categoryIds as $id) {
            $targets[] = "category {$id}";
        }
        foreach ([...$targets, 'all '] as $target) {
            foreach (["store {$store->id}", "city {$store->cityId}", 'all '] as $place) {
                $rule = $this->byPlace["{$target} {$place}"] ?? null;
                if ($rule !== null) {
                    return $rule;
                }
            }
        }

        return null;
    }
}
