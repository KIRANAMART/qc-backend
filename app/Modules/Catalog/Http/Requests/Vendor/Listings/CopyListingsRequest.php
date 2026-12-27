<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Vendor\Listings;

final class CopyListingsRequest extends ListingIdsRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Where to sell them too. Your own locations.
            'location_ids' => ['required', 'list', 'max:50'],
            'location_ids.*' => ['required', 'ulid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...parent::messages(), 'location_ids*' => 'Pick at least one location.'];
    }

    /** @return list<string> */
    public function locationIds(): array
    {
        return $this->ids('location_ids');
    }
}
