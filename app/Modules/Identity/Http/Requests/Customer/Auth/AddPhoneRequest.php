<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Customer\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class AddPhoneRequest extends FormRequest
{
    use NormalisesPhone;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'phone' => $this->phoneRules(),
            'code' => ['required', 'string', 'regex:/\A\d{6}\z/'],
        ];
    }
}
