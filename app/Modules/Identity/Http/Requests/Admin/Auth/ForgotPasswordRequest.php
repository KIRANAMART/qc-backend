<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class ForgotPasswordRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // Email address or 10-digit mobile number; the link goes to the email on file.
            'identifier' => ['required', 'string', 'max:191'],
        ];
    }
}
