<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Commission;

use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;

final class ListCommissionHistoryRequest extends AllCitiesRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // One vendor only. Leave it out for the default and all vendors.
            'vendor_id' => ['sometimes', 'nullable', 'ulid'],
            // From meta.next_cursor.
            'cursor' => ['sometimes', 'nullable', 'string', 'max:500'],
            // Default: 50.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function vendorId(): ?string
    {
        return $this->id('vendor_id');
    }
}
