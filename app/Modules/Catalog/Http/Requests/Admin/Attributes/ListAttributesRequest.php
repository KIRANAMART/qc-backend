<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Attributes;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListAttributesRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Part of the name.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // own = made by staff.
            'kind' => ['sometimes', 'nullable', Rule::in(['built_in', 'own'])],
        ];
    }

    public function search(): ?string
    {
        $search = trim((string) $this->validated('search'));

        return $search === '' ? null : $search;
    }

    public function builtIn(): ?bool
    {
        $kind = $this->validated('kind');

        return is_string($kind) ? $kind === 'built_in' : null;
    }
}
