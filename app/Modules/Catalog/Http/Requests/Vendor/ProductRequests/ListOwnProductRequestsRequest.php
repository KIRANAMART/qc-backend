<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Vendor\ProductRequests;

use App\Modules\Catalog\Application\VendorRequests\VendorRequestFilters;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListOwnProductRequestsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all. withdrawn = taken back.
            'status' => ['sometimes', 'nullable', Rule::enum(ProductRequestStatus::class)],
            // Part of the product or brand name, a request number (NP-000214), or the start of a barcode.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): VendorRequestFilters
    {
        $search = trim((string) $this->validated('search'));

        return new VendorRequestFilters(
            status: ProductRequestStatus::tryFrom((string) $this->validated('status')),
            search: $search === '' ? null : $search,
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }
}
