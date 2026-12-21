<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Customer\Auth;

use App\Modules\Identity\Application\Auth\IndianMobile;

/** Accepts "98765 43210", "+91 98765-43210" etc. and validates the +91XXXXXXXXXX form. */
trait NormalisesPhone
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
        return ['phone.regex' => 'Enter a valid 10-digit Indian mobile number.'];
    }
}
