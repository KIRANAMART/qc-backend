<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Suppliers;

use App\Modules\Inventory\Application\Suppliers\SupplierForm;
use App\Modules\Inventory\Domain\Enums\SupplyGroup;
use App\Modules\Inventory\Domain\Gstin;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use App\Support\Phone\IndianMobile;
use Closure;
use Illuminate\Validation\Rule;

/** The whole form, for a new supplier and for a change. */
class SaveSupplierRequest extends InventoryRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['gstin' => fn (string $value): string => strtoupper(str_replace(' ', '', $value)), 'phone' => fn (string $value): string => IndianMobile::normalise($value) ?? $value] as $field => $clean) {
            if (is_string($this->input($field))) {
                $this->merge([$field => $clean($this->input($field))]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            // On the invoice, when it differs from the name.
            'legal_name' => ['nullable', 'string', 'max:120'],
            // Empty = not registered: its orders have no GST. The check digit is checked.
            'gstin' => ['nullable', 'string', fn (string $field, mixed $value, Closure $fail) => Gstin::isValid((string) $value) ? null : $fail('This GSTIN is not right. Check it letter by letter.')],
            // food | medicines | other
            'sells' => ['required', 'list', 'min:1', 'max:3'],
            'sells.*' => [Rule::enum(SupplyGroup::class), 'distinct'],
            // 14 digits. Needed when it sells food.
            'fssai_number' => [Rule::requiredIf(fn (): bool => $this->isFor(SupplyGroup::Food)), 'nullable', 'digits:14'],
            'fssai_until' => [Rule::requiredIf(fn (): bool => $this->isFor(SupplyGroup::Food)), 'nullable', 'date_format:Y-m-d'],
            // Needed when it sells medicines.
            'drug_licence_number' => [Rule::requiredIf(fn (): bool => $this->isFor(SupplyGroup::Medicines)), 'nullable', 'string', 'max:60'],
            'drug_licence_until' => [Rule::requiredIf(fn (): bool => $this->isFor(SupplyGroup::Medicines)), 'nullable', 'date_format:Y-m-d'],
            'contact_name' => ['required', 'string', 'min:2', 'max:80'],
            // Indian mobile number.
            'phone' => ['required', 'string', 'regex:/\A\+91[6-9]\d{9}\z/'],
            // Without it orders can't be sent by email.
            'email' => ['nullable', 'email:rfc', 'max:254'],
            'address' => ['nullable', 'string', 'max:200'],
            'city_name' => ['nullable', 'string', 'max:80'],
            'pincode' => ['nullable', 'regex:/\A[1-9]\d{5}\z/'],
            // We pay so many days after the delivery: 0, 7, 15, 30 or 45.
            'payment_days' => ['required', 'integer', Rule::in((array) config('inventory.suppliers.payment_days'))],
            // From the order to the delivery.
            'lead_days' => ['required', 'integer', 'min:0', 'max:'.config('inventory.suppliers.max_lead_days')],
            // Without GST. Only a warning on the order.
            'min_order_paise' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            // Where it delivers. Staff of a city send their own cities; others stay as they are.
            'city_ids' => ['required', 'list', 'min:1', 'max:200'],
            'city_ids.*' => ['ulid', 'distinct:ignore_case'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Type a mobile number with 10 digits.',
            'fssai_number.required' => 'A supplier of food needs its FSSAI number.', 'fssai_until.required' => 'Until when is the FSSAI licence valid?',
            'drug_licence_number.required' => 'A supplier of medicines needs its drug licence.', 'drug_licence_until.required' => 'Until when is the drug licence valid?',
            'city_ids.required' => 'Pick at least one city.',
        ];
    }

    public function form(): SupplierForm
    {
        $fields = [];
        foreach (['name', 'legal_name', 'gstin', 'fssai_number', 'fssai_until', 'drug_licence_number', 'drug_licence_until', 'contact_name', 'phone', 'email', 'address', 'city_name', 'pincode'] as $field) {
            $fields[$field] = $this->text($field);
        }
        $smallest = $this->validated('min_order_paise');

        return new SupplierForm([...$fields, 'sells' => array_values((array) $this->validated('sells')), 'payment_days' => (int) $this->validated('payment_days'),
            'lead_days' => (int) $this->validated('lead_days'), 'min_order_paise' => $smallest === null ? null : (int) $smallest], $this->ids('city_ids'));
    }

    private function isFor(SupplyGroup $group): bool
    {
        return in_array($group->value, (array) $this->input('sells'), true);
    }
}
