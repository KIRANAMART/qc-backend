<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Application\Rules\RuleView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A price rule.
 *
 * @property RuleView $resource
 */
final class RuleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $rule = $this->resource->rule;

        return [
            'id' => $rule->id,
            'name' => $rule->name,
            'applies_to' => $rule->applies_to,
            'target_id' => $rule->target_id,
            /** @var string|null Null for all products, or when the category or brand is gone. */
            'target_name' => $this->resource->names['target'],
            'scope_type' => $rule->scope_type,
            'scope_id' => $rule->scope_id,
            /** @var string|null Null for all stores. */
            'scope_name' => $this->resource->names['scope'],
            'method' => $rule->method,
            /** @var float */
            'percent' => $rule->percent_bps / 100,
            'rounding' => $rule->rounding,
            'active' => $rule->active,
            // Prices it sets now.
            'prices' => $this->resource->prices,
            /** @var array{done: int, total: int}|null Pack sizes, while many prices still change in the background. Ask again. */
            'progress' => $this->resource->progress,
            // False for a rule of all stores when you don't work in all cities.
            'can_change' => $this->resource->mayChange,
            'changed_by_name' => $rule->updated_by_name,
            'changed_at' => $rule->updated_at->toIso8601String(),
            'version' => $rule->version,
        ];
    }
}
