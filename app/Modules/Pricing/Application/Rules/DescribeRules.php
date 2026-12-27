<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\Models\PriceUpdate;
use App\Modules\Pricing\Domain\Models\StorePrice;

final class DescribeRules
{
    public function __construct(
        private readonly RuleNames $names,
        private readonly RuleAccess $access,
    ) {}

    public function one(PriceRule $rule): RuleView
    {
        $this->access->mustSee($rule);

        return $this->many([$rule])[0];
    }

    /**
     * @param  iterable<PriceRule>  $rules
     * @return list<RuleView>
     */
    public function many(iterable $rules): array
    {
        $rules = collect($rules);
        $ids = $rules->pluck('id');
        $names = $this->names->of($rules);
        $prices = StorePrice::query()->toBase()->whereIn('rule_id', $ids)->groupBy('rule_id')->selectRaw('rule_id, count(*) as prices')->pluck('prices', 'rule_id');
        $running = PriceUpdate::query()->whereNull('finished_at')->whereIn('rule_id', $ids)->orderBy('id')->get()->keyBy('rule_id');

        return array_values($rules->map(function (PriceRule $rule) use ($names, $prices, $running): RuleView {
            $update = $running->get($rule->id);

            return new RuleView($rule, $names[$rule->id], (int) $prices->get($rule->id, 0),
                $update === null ? null : ['done' => $update->position, 'total' => count($update->pack_size_ids)], $this->access->mayChange($rule->scope_type, $rule->scope_id));
        })->all());
    }
}
