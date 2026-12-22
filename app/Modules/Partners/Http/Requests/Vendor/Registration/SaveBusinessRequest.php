<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Registration;

use App\Modules\Partners\Domain\Enums\BusinessType;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class SaveBusinessRequest extends SaveStepRequest
{
    protected const TEXTS = ['shop_name', 'legal_name', 'building_street', 'area', 'pincode'];

    /** @return array<string, mixed> */
    protected function fieldRules(): array
    {
        return [
            // Customers see this.
            'shop_name' => ['sometimes', 'nullable', 'string', 'max:60'],
            // As on the GST certificate.
            'legal_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'business_type' => ['sometimes', 'nullable', Rule::enum(BusinessType::class)],
            // From GET /stores/cities.
            'city_id' => ['sometimes', 'nullable', 'string', 'ulid', $this->knownCity(...)],
            'building_street' => ['sometimes', 'nullable', 'string', 'max:160'],
            'area' => ['sometimes', 'nullable', 'string', 'max:60'],
            'pincode' => ['sometimes', 'nullable', 'string', 'max:6'],
            // Food needs an FSSAI licence, basic_medicines a drug licence.
            'sells' => ['sometimes', 'nullable', 'array', 'list'],
            'sells.*' => ['required', 'distinct', Rule::enum(ProductGroup::class)],
            'delivery_mode' => ['sometimes', 'nullable', Rule::enum(DeliveryMode::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'shop_name.*' => 'Enter 2 to 60 letters.',
            'legal_name.*' => 'Use up to 120 letters.',
            'business_type.*' => 'Pick a type.',
            'city_id.*' => 'Pick your city.',
            'building_street.*' => 'Use up to 160 letters.',
            'area.*' => 'Use up to 60 letters.',
            'pincode.*' => 'Enter 6 digits.',
            'sells.*' => 'Pick at least one.',
            'sells.*.*' => 'Pick from the list, each one once.',
            'delivery_mode.*' => 'Pick one.',
        ];
    }

    /** @return array<string, mixed> */
    public function values(): array
    {
        $values = parent::values();
        if (array_key_exists('sells', $values)) {
            $sells = (array) $values['sells'];
            // Always in the same order, so another order of the ticks is not a change.
            $values['sells'] = array_values(array_filter(ProductGroup::cases(), fn (ProductGroup $group): bool => in_array($group->value, $sells, true)));
        }
        if (is_string($values['city_id'] ?? null)) {
            $values['city_id'] = Str::lower($values['city_id']);
        }

        return $values;
    }

    private function knownCity(string $attribute, mixed $value, Closure $fail): void
    {
        $id = Str::lower((string) $value);
        if (app(FindsCities::class)->byIds([$id]) === []) {
            $fail('Pick your city.');
        }
    }
}
