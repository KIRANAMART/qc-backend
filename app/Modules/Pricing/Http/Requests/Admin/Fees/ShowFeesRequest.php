<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Fees;

use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Http\Requests\PricingRequest;
use Illuminate\Validation\Rule;

final class ShowFeesRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all.
            'scope_type' => ['sometimes', Rule::enum(RuleScope::class)],
            // The city or store.
            'scope_id' => ['nullable', 'ulid', 'required_if:scope_type,city,store', 'prohibited_if:scope_type,all'],
        ];
    }

    public function scopeType(): RuleScope
    {
        return RuleScope::from((string) ($this->validated('scope_type') ?? 'all'));
    }

    public function scopeId(): ?string
    {
        return $this->scopeType() === RuleScope::All ? null : $this->id('scope_id');
    }
}
