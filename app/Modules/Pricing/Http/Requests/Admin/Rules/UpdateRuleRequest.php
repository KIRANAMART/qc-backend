<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Rules;

final class UpdateRuleRequest extends RuleRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        // Of the rule as you loaded it.
        return [...parent::rules(), 'version' => ['required', 'integer', 'min:1']];
    }
}
