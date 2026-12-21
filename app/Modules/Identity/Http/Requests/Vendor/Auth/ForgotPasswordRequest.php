<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Vendor\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class ForgotPasswordRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // 10-digit mobile number or email address; the link goes by SMS (and email if set).
            'identifier' => ['required', 'string', 'max:191'],
        ];
    }
}
