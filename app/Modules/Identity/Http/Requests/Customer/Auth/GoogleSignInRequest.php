<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Customer\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class GoogleSignInRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // The ID token (JWT) from Google Identity Services / Google Sign-In on the device.
            'id_token' => ['required', 'string', 'max:4096'],
        ];
    }
}
