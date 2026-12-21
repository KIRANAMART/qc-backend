<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class ResetPasswordRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:255'],
            // IAM-W1: at least 10 characters with upper and lower case letters and a number.
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::min(10)->mixedCase()->numbers()],
            'password_confirmation' => ['required', 'string'],
        ];
    }
}
