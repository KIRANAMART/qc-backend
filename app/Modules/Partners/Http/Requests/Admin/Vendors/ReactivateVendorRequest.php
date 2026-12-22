<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Admin\Vendors;

final class ReactivateVendorRequest extends VendorNoteRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Staff only.
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['note.*' => 'Use up to 300 letters.'];
    }
}
