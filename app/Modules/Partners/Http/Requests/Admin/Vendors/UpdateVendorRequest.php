<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Admin\Vendors;

use App\Modules\Partners\Application\Vendors\VendorData;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Support\Phone\IndianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class UpdateVendorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $clean = [];
        if (is_string($this->input('shop_name'))) {
            $clean['shop_name'] = Str::squish($this->input('shop_name'));
        }
        if (is_string($this->input('contact_email'))) {
            $clean['contact_email'] = mb_strtolower(trim($this->input('contact_email')));
        }
        if (is_string($this->input('contact_phone'))) {
            $clean['contact_phone'] = IndianPhone::normalise($this->input('contact_phone')) ?? $this->input('contact_phone');
        }

        $this->merge($clean);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Customers see it. Unique in the city, ignoring case.
            'shop_name' => ['required', 'string', 'min:2', 'max:60'],
            // basic_medicines needs a drug licence on file, everything else an FSSAI licence.
            'sells' => ['required', 'array', 'list', 'min:1'],
            'sells.*' => ['required', 'distinct', Rule::enum(ProductGroup::class)],
            // 10 digits, mobile or landline with area code. Sent back as +91XXXXXXXXXX.
            'contact_phone' => ['required', 'string', 'regex:/\A\+91[1-9]\d{9}\z/'],
            'contact_email' => ['required', 'string', 'email', 'max:191'],
            // Can't change while orders are open.
            'delivery_mode' => ['required', Rule::enum(DeliveryMode::class)],
            // The version you loaded; 409 VENDOR_VERSION_CONFLICT when someone changed the vendor since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'shop_name.*' => 'Enter 2 to 60 letters.',
            'sells.*' => 'Pick at least one.',
            'sells.*.*' => 'Pick from the list, each one once.',
            'contact_phone.*' => 'Enter a 10 digit number.',
            'contact_email.*' => 'Enter a full email address.',
            'delivery_mode.*' => 'Pick how the orders are delivered.',
        ];
    }

    public function vendorData(): VendorData
    {
        /** @var list<string> $sells */
        $sells = $this->validated('sells');

        return new VendorData(
            shopName: (string) $this->validated('shop_name'),
            // Always in the same order, so another order of the ticks is not a change.
            sells: array_values(array_filter(ProductGroup::cases(), fn (ProductGroup $group): bool => in_array($group->value, $sells, true))),
            contactPhone: (string) $this->validated('contact_phone'),
            contactEmail: (string) $this->validated('contact_email'),
            deliveryMode: DeliveryMode::from((string) $this->validated('delivery_mode')),
        );
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
