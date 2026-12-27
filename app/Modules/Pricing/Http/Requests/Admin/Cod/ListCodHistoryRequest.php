<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Cod;

use App\Modules\Pricing\Http\Requests\PricingRequest;

final class ListCodHistoryRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // One city only. Leave it out for the default and all cities.
            'city_id' => ['sometimes', 'nullable', 'ulid'],
            // From meta.next_cursor.
            'cursor' => ['sometimes', 'nullable', 'string', 'max:500'],
            // Default: 50.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function cityId(): ?string
    {
        return $this->id('city_id');
    }
}
