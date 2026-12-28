<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Vendor;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class SaveListingLevelsRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'levels' => ['required', 'list', 'max:'.(int) config('inventory.vendor_stock.max_at_once')],
            'levels.*.listing_id' => ['required', 'ulid', 'distinct:ignore_case'],
            // You see the product on the low stock list when this many or fewer can be sold. Null = no warning.
            'levels.*.low_at' => ['present', 'nullable', 'integer', 'min:0', 'max:'.(int) config('inventory.vendor_stock.max_level')],
            // true = the same product at all your locations.
            'all_locations' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['levels.max' => 'Save up to 100 levels at once.', 'levels.*.low_at.*' => 'Type a whole number from 0 to 9,999, or leave it empty.', 'levels.*.listing_id.distinct' => 'This product is in the list twice.'];
    }

    /** @return array<string, int|null> by listing id */
    public function levels(): array
    {
        $levels = [];
        foreach ((array) $this->validated('levels') as $row) {
            $levels[strtolower((string) $row['listing_id'])] = isset($row['low_at']) ? (int) $row['low_at'] : null;
        }

        return $levels;
    }
}
