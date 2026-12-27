<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Imports;

use App\Modules\Catalog\Application\Imports\ListImportProducts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListImportProductsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all, in the order of the file.
            'show' => ['sometimes', 'nullable', Rule::in(ListImportProducts::SHOW)],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
