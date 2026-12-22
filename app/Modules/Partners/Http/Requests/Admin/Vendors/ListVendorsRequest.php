<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Admin\Vendors;

use App\Modules\Partners\Application\Vendors\VendorFilters;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListVendorsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Part of the shop or legal name, the number (VN-000012), or the full owner mobile.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'city_id' => ['sometimes', 'nullable', 'ulid'],
            'delivery_mode' => ['sometimes', 'nullable', Rule::enum(DeliveryMode::class)],
            'status' => ['sometimes', 'nullable', Rule::enum(VendorStatus::class)],
            // Default: name (A to Z).
            'sort' => ['sometimes', Rule::in(VendorFilters::SORTS)],
            // Default: asc.
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): VendorFilters
    {
        $search = $this->validated('search');
        $cityId = $this->validated('city_id');
        $mode = $this->validated('delivery_mode');
        $status = $this->validated('status');

        return new VendorFilters(
            search: is_string($search) && trim($search) !== '' ? trim($search) : null,
            // Ids are stored in lower case.
            cityId: is_string($cityId) ? strtolower($cityId) : null,
            deliveryMode: is_string($mode) ? DeliveryMode::from($mode) : null,
            status: is_string($status) ? VendorStatus::from($status) : null,
            sort: (string) ($this->validated('sort') ?? 'name'),
            descending: $this->validated('direction') === 'desc',
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }
}
