<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Fees;

use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Http\Requests\Admin\Settings\SettingRequest;
use Illuminate\Validation\Rule;

/** The place of the fees, for both kinds. */
abstract class SaveFeesRequest extends SettingRequest
{
    /** @return array<string, mixed> */
    protected function placeRules(): array
    {
        return [
            'scope_type' => ['required', Rule::enum(RuleScope::class)],
            // The city or store.
            'scope_id' => ['nullable', 'ulid', 'required_unless:scope_type,all', 'prohibited_if:scope_type,all'],
            ...$this->changeRules(0),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['scope_id.*' => 'Pick the city or store.'];
    }

    public function scopeType(): RuleScope
    {
        return RuleScope::from((string) $this->validated('scope_type'));
    }

    public function scopeId(): ?string
    {
        return $this->id('scope_id');
    }
}
