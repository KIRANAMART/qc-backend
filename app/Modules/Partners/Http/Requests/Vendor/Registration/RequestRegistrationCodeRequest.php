<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Registration;

final class RequestRegistrationCodeRequest extends PhoneRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // The owner's 10-digit Indian mobile number, with or without +91. It becomes the login.
            'phone' => $this->phoneRules(),
        ];
    }
}
