<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Customer;

use App\Modules\Stores\Application\ServiceRequests\ServiceRequestData;
use App\Support\Geo\GeoPoint;
use App\Support\Phone\IndianMobile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

final class CreateServiceRequestRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['area', 'city', 'consent_text'] as $field) {
            if (is_string($value = $this->input($field))) {
                $value = Str::squish($value);
                $this->merge([$field => $value === '' ? null : $value]);
            }
        }

        if (is_string($phone = $this->input('phone')) && ($mobile = IndianMobile::normalise($phone)) !== null) {
            $this->merge(['phone' => $mobile]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Indian mobile. No OTP.
            'phone' => ['required', 'string', 'regex:/\A\+91[6-9]\d{9}\z/'],
            // The pin, inside India, with area, city and pincode as the map gives them.
            'latitude' => ['required', 'numeric', 'between:6,38'],
            'longitude' => ['required', 'numeric', 'between:68,98'],
            'area' => ['required', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:80'],
            'pincode' => ['required', 'string', 'regex:/\A[1-9]\d{5}\z/'],
            // The exact words next to the button that the customer agreed to.
            'consent_text' => ['required', 'string', 'min:10', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.*' => 'Enter a 10-digit mobile number.',
            'latitude.*' => 'Pick a place in India.',
            'longitude.*' => 'Pick a place in India.',
            'area.*' => 'Pick a place on the map.',
            'city.*' => 'Pick a place on the map.',
            'pincode.*' => 'We need a 6-digit pincode. Pick a place nearby.',
            'consent_text.*' => 'Send the text the customer agreed to, 10 to 300 characters.',
        ];
    }

    public function serviceRequest(): ServiceRequestData
    {
        $city = $this->validated('city');

        return new ServiceRequestData(
            phone: (string) $this->validated('phone'),
            location: new GeoPoint((float) $this->validated('latitude'), (float) $this->validated('longitude')),
            area: (string) $this->validated('area'),
            city: is_string($city) ? $city : null,
            pincode: (string) $this->validated('pincode'),
            consentText: (string) $this->validated('consent_text'),
        );
    }
}
