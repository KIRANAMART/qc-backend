<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Cities;

use App\Modules\Stores\Application\Cities\CityFilters;
use App\Modules\Stores\Domain\Enums\CityStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListCitiesRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Part of the city name, state or code.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'nullable', Rule::enum(CityStatus::class)],
            // Default: name (A to Z).
            'sort' => ['sometimes', Rule::in(CityFilters::SORTS)],
            // Default: asc.
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): CityFilters
    {
        $search = $this->validated('search');
        $status = $this->validated('status');

        return new CityFilters(
            search: is_string($search) && trim($search) !== '' ? trim($search) : null,
            status: is_string($status) ? CityStatus::from($status) : null,
            sort: (string) ($this->validated('sort') ?? 'name'),
            descending: $this->validated('direction') === 'desc',
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }
}
