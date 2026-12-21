<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // Email address or 10-digit mobile number.
            'identifier' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'max:255'],
            // Keep the session up to 30 days instead of ending after 8 hours idle.
            'remember' => ['sometimes', 'boolean'],
        ];
    }
}
