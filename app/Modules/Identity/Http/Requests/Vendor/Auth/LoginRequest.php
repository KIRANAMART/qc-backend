<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Vendor\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // 10-digit mobile number (the login id) or the email address on the account.
            'identifier' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'max:255'],
            // Keep the session up to 30 days instead of ending after 8 hours idle.
            'remember' => ['sometimes', 'boolean'],
        ];
    }
}
