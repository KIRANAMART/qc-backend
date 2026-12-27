<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Domain\Models\PriceRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/** Puts the form into a rule, after checking who may do it and that no other rule is for the same place. */
final class FillRule
{
    public function __construct(
        private readonly RuleAccess $access,
        private readonly RuleNames $names,
    ) {}

    public function __invoke(PriceRule $rule, RuleData $data): PriceRule
    {
        $this->access->mustChange($data->scopeType, $data->scopeId);
        $rule->fill([
            'applies_to' => $data->appliesTo, 'target_id' => $data->targetId, 'scope_type' => $data->scopeType, 'scope_id' => $data->scopeId,
            'method' => $data->method, 'percent_bps' => $data->percentBps, 'rounding' => $data->rounding, 'active' => $data->active,
        ]);
        $names = $this->names->of([$rule])[(string) $rule->id];
        foreach (['target_id' => [$data->targetId, $names['target']], 'scope_id' => [$data->scopeId, $names['scope']]] as $field => [$id, $name]) {
            if ($id !== null && $name === null) {
                throw ValidationException::withMessages([$field => 'This is not there any more. Pick another one.']);
            }
        }
        $rule->name = mb_substr($data->name ?? ($names['target'] ?? 'All products').', '.($names['scope'] ?? 'all stores'), 0, 80);

        $other = PriceRule::query()->where('applies_to', $data->appliesTo)->where('target_id', $data->targetId)->where('scope_type', $data->scopeType)->where('scope_id', $data->scopeId)
            ->when($rule->exists, fn (Builder $query) => $query->whereKeyNot($rule->id))->first();
        if ($other !== null) {
            throw PricingException::ruleExists($other);
        }

        return $rule;
    }
}
