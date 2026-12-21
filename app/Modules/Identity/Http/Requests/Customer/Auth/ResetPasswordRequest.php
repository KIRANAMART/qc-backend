<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Customer\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class ResetPasswordRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255', Password::min(8)->letters()->numbers()],
        ];
    }
}
