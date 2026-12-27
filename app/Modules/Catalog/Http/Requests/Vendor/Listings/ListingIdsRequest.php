<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Vendor\Listings;

use Illuminate\Foundation\Http\FormRequest;

/** Pause, resume or remove several listings at once. */
class ListingIdsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'listing_ids' => ['required', 'list', 'max:100'],
            'listing_ids.*' => ['required', 'ulid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'listing_ids.max' => 'Pick up to 100 at once.',
            'listing_ids.*' => 'Pick at least one product.',
        ];
    }

    /** @return list<string> */
    public function listingIds(): array
    {
        return $this->ids('listing_ids');
    }

    /** @return list<string> */
    protected function ids(string $field): array
    {
        return array_values(array_unique(array_map(fn (mixed $id): string => strtolower((string) $id), (array) $this->validated($field))));
    }
}
