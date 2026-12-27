<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Vendor\Listings;

use Illuminate\Foundation\Http\FormRequest;

final class AddListingsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // From GET /vendor/v1/catalog/products.
            'product_id' => ['required', 'ulid'],
            'pack_size_ids' => ['required', 'list', 'max:20'],
            'pack_size_ids.*' => ['required', 'ulid'],
            // Your own locations. Leave it out when your stock is in our dark stores.
            'location_ids' => ['sometimes', 'list', 'max:50'],
            'location_ids.*' => ['required', 'ulid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'product_id.*' => 'Pick a product.',
            'pack_size_ids*' => 'Pick at least one size.',
            'location_ids*' => 'Pick at least one location.',
        ];
    }

    public function productId(): string
    {
        return strtolower((string) $this->validated('product_id'));
    }

    /** @return list<string> */
    public function packSizeIds(): array
    {
        return $this->ids('pack_size_ids');
    }

    /** @return list<string> */
    public function locationIds(): array
    {
        return $this->ids('location_ids');
    }

    /** @return list<string> */
    private function ids(string $field): array
    {
        return array_values(array_unique(array_map(fn (mixed $id): string => strtolower((string) $id), (array) ($this->validated($field) ?? []))));
    }
}
