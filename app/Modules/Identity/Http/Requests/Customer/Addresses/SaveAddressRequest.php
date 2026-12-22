<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Customer\Addresses;

use App\Modules\Identity\Application\CustomerAddresses\AddressData;
use App\Modules\Identity\Domain\Enums\AddressLabel;
use App\Support\Geo\GeoPoint;
use App\Support\Phone\IndianMobile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Create and update share one form (STR-W4), so they share one request: always send every field. */
final class SaveAddressRequest extends FormRequest
{
    private const TEXTS = ['custom_label', 'house', 'building_street', 'landmark', 'area', 'city', 'receiver_name'];

    protected function prepareForValidation(): void
    {
        foreach (self::TEXTS as $field) {
            if (is_string($value = $this->input($field))) {
                $value = Str::squish($value);
                $this->merge([$field => $value === '' ? null : $value]);
            }
        }

        if (is_string($phone = $this->input('receiver_phone')) && ($mobile = IndianMobile::normalise($phone)) !== null) {
            $this->merge(['receiver_phone' => $mobile]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'label' => ['required', Rule::enum(AddressLabel::class)],
            // The name for label other; null for home and work.
            'custom_label' => ['present', 'nullable', 'required_if:label,other', 'string', 'min:2', 'max:20'],
            // Flat, house or floor.
            'house' => ['required', 'string', 'max:60'],
            'building_street' => ['required', 'string', 'min:2', 'max:100'],
            'landmark' => ['present', 'nullable', 'string', 'max:100'],
            // Area, city and pincode of the pin, as the map gives them. City is empty outside towns.
            'area' => ['required', 'string', 'max:150'],
            'city' => ['present', 'nullable', 'string', 'max:80'],
            'pincode' => ['required', 'string', 'regex:/\A[1-9]\d{5}\z/'],
            // The pin, inside India.
            'latitude' => ['required', 'numeric', 'between:6,38'],
            'longitude' => ['required', 'numeric', 'between:68,98'],
            'receiver_name' => ['required', 'string', 'min:2', 'max:60'],
            // Indian mobile of who receives the order. No OTP.
            'receiver_phone' => ['required', 'string', 'regex:/\A\+91[6-9]\d{9}\z/'],
            // True makes it the default. False changes nothing: make another address the default instead.
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'label.*' => 'Pick Home, Work or Other.',
            'custom_label.*' => 'Give this address a name of 2 to 20 characters.',
            'house.*' => 'Enter your flat, house or floor, up to 60 characters.',
            'building_street.*' => 'Enter your building or street, 2 to 100 characters.',
            'landmark.*' => 'Use up to 100 characters.',
            'area.*' => 'Put the pin on your building.',
            'city.*' => 'Put the pin on your building.',
            'pincode.*' => 'We need a 6-digit pincode. Move the pin.',
            'latitude.*' => 'Put the pin on a place in India.',
            'longitude.*' => 'Put the pin on a place in India.',
            'receiver_name.*' => 'Enter a name of 2 to 60 characters.',
            'receiver_phone.*' => 'Enter a 10-digit mobile number.',
        ];
    }

    public function addressData(): AddressData
    {
        $label = AddressLabel::from($this->text('label'));

        return new AddressData(
            label: $label,
            customLabel: $label === AddressLabel::Other ? $this->text('custom_label') : null,
            house: $this->text('house'),
            buildingStreet: $this->text('building_street'),
            landmark: $this->optional('landmark'),
            area: $this->text('area'),
            city: $this->optional('city'),
            pincode: $this->text('pincode'),
            location: new GeoPoint((float) $this->validated('latitude'), (float) $this->validated('longitude')),
            receiverName: $this->text('receiver_name'),
            receiverPhone: $this->text('receiver_phone'),
            makeDefault: $this->boolean('is_default'),
        );
    }

    private function text(string $field): string
    {
        return (string) $this->validated($field);
    }

    private function optional(string $field): ?string
    {
        $value = $this->validated($field);

        return is_string($value) ? $value : null;
    }
}
