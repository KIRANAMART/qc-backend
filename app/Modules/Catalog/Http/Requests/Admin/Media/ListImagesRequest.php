<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Media;

use App\Modules\Catalog\Application\Media\ImageFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListImagesRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Part of the file name, alt text or product name, or the start of a SKU.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Default: all.
            'show' => ['sometimes', Rule::in(ImageFilters::SHOW)],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 40.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): ImageFilters
    {
        $search = trim((string) $this->validated('search'));

        return new ImageFilters(
            search: $search === '' ? null : $search,
            show: (string) ($this->validated('show') ?? 'all'),
            perPage: (int) ($this->validated('per_page') ?? 40),
        );
    }
}
