<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Customer\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class VerifyOtpRequest extends FormRequest
{
    use NormalisesPhone;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'phone' => $this->phoneRules(),
            // The 6-digit code from the SMS.
            'code' => ['required', 'string', 'regex:/\A\d{6}\z/'],
            // From POST /auth/google (202): links that Google account to this mobile's account.
            'google_link_token' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
