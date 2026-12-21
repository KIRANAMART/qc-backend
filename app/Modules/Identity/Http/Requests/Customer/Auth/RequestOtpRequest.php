<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Customer\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class RequestOtpRequest extends FormRequest
{
    use NormalisesPhone;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // 10-digit Indian mobile number, with or without +91.
            'phone' => $this->phoneRules(),
        ];
    }
}
