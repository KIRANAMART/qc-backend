<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\ProductRequests;

use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Http\Requests\Admin\Products\ProductRequest;

/** The product form, filled in from the request. It always makes an active product, so there is no status. */
final class ApproveProductRequestRequest extends ProductRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['status'], $rules['pack_sizes.*.id']);

        return [
            ...$rules,
            // The size the vendor sent that this is; leave it out for a size you add. The vendor sells the linked ones.
            'pack_sizes.*.request_size_id' => ['sometimes', 'nullable', 'ulid'],
            // An image of the media library, or the id of a photo of this request: it is copied into the library.
            'images.*.image_id' => ['required', 'ulid', 'distinct:ignore_case'],
        ];
    }

    /** @return array<int, string> place in pack_sizes => size of the request */
    public function sentSizes(): array
    {
        $sizes = [];
        foreach (array_values((array) $this->validated('pack_sizes')) as $index => $row) {
            if (is_array($row) && is_string($row['request_size_id'] ?? null)) {
                $sizes[$index] = strtolower($row['request_size_id']);
            }
        }

        return $sizes;
    }

    protected function optional(): string
    {
        return 'sometimes';
    }

    protected function status(): ProductStatus
    {
        return ProductStatus::Active;
    }
}
