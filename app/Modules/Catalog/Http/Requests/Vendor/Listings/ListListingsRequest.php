<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Vendor\Listings;

use App\Modules\Catalog\Application\Listings\ListingFilters;
use App\Modules\Catalog\Domain\Enums\ListingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListListingsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all locations.
            'location_id' => ['sometimes', 'nullable', 'ulid'],
            'status' => ['sometimes', 'nullable', Rule::enum(ListingStatus::class)],
            // Words from the brand, name or size ("amul 500 ml"), or the start of a barcode.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Also everything below it.
            'category_id' => ['sometimes', 'nullable', 'ulid'],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): ListingFilters
    {
        $search = trim((string) $this->validated('search'));

        return new ListingFilters(
            locationId: $this->id('location_id'),
            status: ListingStatus::tryFrom((string) $this->validated('status')),
            search: $search === '' ? null : $search,
            categoryId: $this->id('category_id'),
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }

    private function id(string $field): ?string
    {
        $id = $this->validated($field);

        return is_string($id) ? strtolower($id) : null;
    }
}
