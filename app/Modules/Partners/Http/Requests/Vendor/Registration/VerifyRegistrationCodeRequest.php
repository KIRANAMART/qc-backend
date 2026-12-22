<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Registration;

final class VerifyRegistrationCodeRequest extends PhoneRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'phone' => $this->phoneRules(),
            // The 6-digit code from the SMS.
            'code' => ['required', 'string', 'regex:/\A\d{6}\z/'],
        ];
    }
}
