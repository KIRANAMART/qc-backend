<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Rules;

use App\Modules\Pricing\Application\Rules\RuleData;
use App\Modules\Pricing\Domain\Enums\Rounding;
use App\Modules\Pricing\Domain\Enums\RuleMethod;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Enums\RuleTarget;
use App\Modules\Pricing\Http\Requests\PricingRequest;
use Illuminate\Validation\Rule;

/** The rule form: create, change, on and off, and the preview. */
class RuleRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Leave it out and we make one, like "Dairy, Bengaluru".
            'name' => ['sometimes', 'nullable', 'string', 'max:80'],
            'applies_to' => ['required', Rule::enum(RuleTarget::class)],
            // The category or brand.
            'target_id' => ['nullable', 'ulid', 'required_unless:applies_to,all', 'prohibited_if:applies_to,all'],
            'scope_type' => ['required', Rule::enum(RuleScope::class)],
            // The city or store.
            'scope_id' => ['nullable', 'ulid', 'required_unless:scope_type,all', 'prohibited_if:scope_type,all'],
            // markup: on top of the buying cost. off_mrp: below the MRP.
            'method' => ['required', Rule::enum(RuleMethod::class)],
            // Up to 2 decimals. markup up to 500, off_mrp up to 90.
            'percent' => ['required', 'numeric', 'decimal:0,2', 'min:0', $this->input('method') === RuleMethod::Markup->value ? 'max:500' : 'max:90'],
            // nine: the nearest price that ends in 9 rupees, from 20 rupees.
            'rounding' => ['required', Rule::enum(Rounding::class)],
            // Default: on.
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'target_id.*' => 'Pick the category or brand.',
            'scope_id.*' => 'Pick the city or store.',
            'percent.*' => 'Enter a percent with up to 2 decimals, like 12.5.',
            'percent.max' => 'Enter up to :max percent.',
        ];
    }

    public function form(): RuleData
    {
        return new RuleData(
            name: $this->text('name'),
            appliesTo: RuleTarget::from((string) $this->validated('applies_to')),
            targetId: $this->id('target_id'),
            scopeType: RuleScope::from((string) $this->validated('scope_type')),
            scopeId: $this->id('scope_id'),
            method: RuleMethod::from((string) $this->validated('method')),
            percentBps: (int) round((float) $this->validated('percent') * 100),
            rounding: Rounding::from((string) $this->validated('rounding')),
            active: $this->boolean('active', true),
        );
    }
}
