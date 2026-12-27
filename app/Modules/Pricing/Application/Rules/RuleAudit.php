<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\PriceRule;

final class RuleAudit
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @param  'rule.created'|'rule.updated'|'rule.deleted'  $action
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, PriceRule $rule, array $before, array $after): void
    {
        $this->audit->record('pricing', $action, 'price_rule', $rule->id, $before, $after,
            cityId: $rule->scope_type === RuleScope::City ? $rule->scope_id : null, storeId: $rule->scope_type === RuleScope::Store ? $rule->scope_id : null);
    }

    /** @return array<string, mixed> */
    public static function snapshot(PriceRule $rule): array
    {
        return [
            'name' => $rule->name, 'applies_to' => $rule->applies_to->value, 'target_id' => $rule->target_id, 'scope_type' => $rule->scope_type->value, 'scope_id' => $rule->scope_id,
            'method' => $rule->method->value, 'percent' => $rule->percent_bps / 100, 'rounding' => $rule->rounding->value, 'active' => $rule->active,
        ];
    }
}
