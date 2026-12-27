<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Commission;

use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;

final class ListVendorRatesRequest extends AllCitiesRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Shop name or number, like VN-000012.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'city_id' => ['sometimes', 'nullable', 'ulid'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function words(): ?string
    {
        return $this->text('search');
    }

    public function cityId(): ?string
    {
        return $this->id('city_id');
    }
}
