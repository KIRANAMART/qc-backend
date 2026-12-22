<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Registration;

use Illuminate\Foundation\Http\FormRequest;

final class SubmitApplicationRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // "These details and files are true and belong to this business." Needed the first time only.
            'details_confirmed' => ['sometimes', 'boolean'],
            // "I agree to the vendor terms." Needed the first time only.
            'terms_accepted' => ['sometimes', 'boolean'],
        ];
    }
}
