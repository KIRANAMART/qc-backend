<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Fees;

use App\Modules\Pricing\Domain\Enums\FeeKind;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Enums\SettingSubject;
use App\Modules\Pricing\Http\Requests\PricingRequest;
use Illuminate\Validation\Rule;

final class ListFeeHistoryRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(FeeKind::class)],
            // Leave it out for all places.
            'scope_type' => ['sometimes', 'nullable', Rule::enum(RuleScope::class)],
            // The city or store.
            'scope_id' => ['nullable', 'ulid', 'required_if:scope_type,city,store', 'prohibited_if:scope_type,all'],
            // From meta.next_cursor.
            'cursor' => ['sometimes', 'nullable', 'string', 'max:500'],
            // Default: 50.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function subject(): SettingSubject
    {
        return $this->validated('kind') === FeeKind::Charges->value ? SettingSubject::Charges : SettingSubject::Delivery;
    }

    public function scopeType(): ?RuleScope
    {
        return RuleScope::tryFrom((string) $this->validated('scope_type'));
    }

    public function scopeId(): ?string
    {
        return $this->id('scope_id');
    }

    public function perPage(): int
    {
        return $this->integer('per_page', 50);
    }
}
