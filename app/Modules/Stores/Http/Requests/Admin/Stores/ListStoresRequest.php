<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Stores;

use App\Modules\Stores\Application\Stores\StoreFilters;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Enums\StoreType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListStoresRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Part of the store name or code, or the start of the pincode.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'city_id' => ['sometimes', 'nullable', 'ulid'],
            'type' => ['sometimes', 'nullable', Rule::enum(StoreType::class)],
            'status' => ['sometimes', 'nullable', Rule::enum(StoreStatus::class)],
            // Default: name (A to Z).
            'sort' => ['sometimes', Rule::in(StoreFilters::SORTS)],
            // Default: asc.
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): StoreFilters
    {
        $search = $this->validated('search');
        $cityId = $this->validated('city_id');
        $type = $this->validated('type');
        $status = $this->validated('status');

        return new StoreFilters(
            search: is_string($search) && trim($search) !== '' ? trim($search) : null,
            // Ids are stored in lower case.
            cityId: is_string($cityId) ? strtolower($cityId) : null,
            type: is_string($type) ? StoreType::from($type) : null,
            status: is_string($status) ? StoreStatus::from($status) : null,
            sort: (string) ($this->validated('sort') ?? 'name'),
            descending: $this->validated('direction') === 'desc',
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }
}
