<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Vendor\ProductRequests;

use Illuminate\Foundation\Http\FormRequest;

final class CheckForProductRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // A barcode or a product name.
            'search' => ['required', 'string', 'min:2', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['search.*' => 'Enter a barcode or a product name.'];
    }

    public function search(): string
    {
        return trim((string) $this->validated('search'));
    }
}
