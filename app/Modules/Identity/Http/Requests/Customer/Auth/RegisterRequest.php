<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Customer\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class RegisterRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:191'],
            // At least 8 characters with a letter and a number.
            'password' => ['required', 'string', 'max:255', Password::min(8)->letters()->numbers()],
            'name' => ['sometimes', 'nullable', 'string', 'max:120'],
        ];
    }
}
