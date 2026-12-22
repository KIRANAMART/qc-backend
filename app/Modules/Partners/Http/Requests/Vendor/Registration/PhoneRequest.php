<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Registration;

use App\Support\Phone\IndianMobile;
use Illuminate\Foundation\Http\FormRequest;

/** Accepts "98765 43210", "+91 98765-43210" etc. */
abstract class PhoneRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        if (is_string($phone) && ($normalised = IndianMobile::normalise($phone)) !== null) {
            $this->merge(['phone' => $normalised]);
        }
    }

    /** @return list<string> */
    protected function phoneRules(): array
    {
        return ['required', 'string', 'regex:/\A\+91[6-9]\d{9}\z/'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['phone.*' => 'Enter a 10 digit mobile number.', 'code.*' => 'Enter the 6 digits from the SMS.'];
    }

    public function phone(): string
    {
        return (string) $this->validated('phone');
    }
}
