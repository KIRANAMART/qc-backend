<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\ProductRequests;

use App\Modules\Catalog\Application\ProductRequests\SizeChoice;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;

final class MergeProductRequestRequest extends CatalogChangeRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // An active product.
            'product_id' => ['required', 'ulid'],
            // Every size the vendor sent, once.
            'sizes' => ['required', 'list', 'max:20'],
            'sizes.*.request_size_id' => ['required', 'ulid'],
            // The pack size of the product it is; null = add it to the product.
            'sizes.*.pack_size_id' => ['present', 'nullable', 'ulid'],
            // Also add the photos of the vendor to the product, after its own. Default: false.
            'add_photos' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'product_id.*' => 'Pick a product.',
            'sizes.*' => 'Pick what to do with every size the vendor sent.',
        ];
    }

    public function productId(): string
    {
        return strtolower((string) $this->validated('product_id'));
    }

    /** @return list<SizeChoice> */
    public function choices(): array
    {
        return array_values(array_map(fn (array $row): SizeChoice => new SizeChoice(
            strtolower((string) $row['request_size_id']),
            is_string($row['pack_size_id']) ? strtolower($row['pack_size_id']) : null,
        ), (array) $this->validated('sizes')));
    }

    public function addPhotos(): bool
    {
        return (bool) $this->validated('add_photos');
    }
}
