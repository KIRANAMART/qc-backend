<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Fees;

use App\Modules\Pricing\Domain\Enums\FeeKind;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Http\Requests\Admin\Settings\SettingRequest;
use Illuminate\Validation\Rule;

final class RemoveOwnFeesRequest extends SettingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(FeeKind::class)],
            // The default can be changed, not removed.
            'scope_type' => ['required', 'in:city,store'],
            'scope_id' => ['required', 'ulid'],
            ...$this->changeRules(1),
        ];
    }

    public function kind(): FeeKind
    {
        return FeeKind::from((string) $this->validated('kind'));
    }

    /** @return RuleScope::City|RuleScope::Store */
    public function scopeType(): RuleScope
    {
        return $this->validated('scope_type') === 'store' ? RuleScope::Store : RuleScope::City;
    }

    public function scopeId(): string
    {
        return (string) $this->id('scope_id');
    }
}
