<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Rules;

use App\Modules\Pricing\Domain\Models\PriceRule;

final class PreviewRuleRequest extends RuleRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        // The rule you are changing. Leave it out for a new one.
        return [...parent::rules(), 'rule_id' => ['sometimes', 'nullable', 'ulid']];
    }

    public function saved(): ?PriceRule
    {
        $id = $this->id('rule_id');

        return $id === null ? null : PriceRule::query()->findOrFail($id);
    }
}
