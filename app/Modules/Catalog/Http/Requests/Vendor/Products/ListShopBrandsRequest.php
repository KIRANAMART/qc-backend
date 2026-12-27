<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Vendor\Products;

use Illuminate\Foundation\Http\FormRequest;

final class ListShopBrandsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Part of the name.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Only brands with a product you can sell, for the filter. Default: false.
            'with_products' => ['sometimes', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function search(): ?string
    {
        $search = trim((string) $this->validated('search'));

        return $search === '' ? null : $search;
    }

    public function withProducts(): bool
    {
        return $this->boolean('with_products');
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? 20);
    }
}
