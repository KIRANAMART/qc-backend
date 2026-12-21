<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Vendor\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class ResetPasswordRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            // Token from the SMS/email link (forgot password or invite).
            'token' => ['required', 'string', 'max:255'],
            // Same policy as staff: at least 10 characters with upper and lower case letters and a number.
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::min(10)->mixedCase()->numbers()],
            'password_confirmation' => ['required', 'string'],
        ];
    }
}
