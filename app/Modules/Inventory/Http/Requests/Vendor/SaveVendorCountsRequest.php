<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Vendor;

use App\Modules\Inventory\Application\VendorStock\VendorCount;
use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class SaveVendorCountsRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'counts' => ['required', 'list', 'max:'.(int) config('inventory.vendor_stock.max_at_once')],
            'counts.*.listing_id' => ['required', 'ulid', 'distinct:ignore_case'],
            // All pieces on the shelf now, also those promised to orders that are not packed yet. 0 is a count too.
            'counts.*.on_hand' => ['required', 'integer', 'min:0', 'max:'.(int) config('inventory.vendor_stock.max_pieces')],
            // on_hand as you loaded it, null when the product had no number.
            'counts.*.seen_on_hand' => ['present', 'nullable', 'integer', 'min:0'],
            // true = yes, more than 500 pieces on top are right.
            'confirm_unusual' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['counts.max' => 'Save up to 100 products at once.', 'counts.*.on_hand.*' => 'Type a whole number from 0 to 99,999.', 'counts.*.listing_id.distinct' => 'This product is in the list twice.'];
    }

    /** @return list<VendorCount> */
    public function counts(): array
    {
        return array_values(array_map(fn (array $row): VendorCount => new VendorCount(strtolower((string) $row['listing_id']), (int) $row['on_hand'], isset($row['seen_on_hand']) ? (int) $row['seen_on_hand'] : null), (array) $this->validated('counts')));
    }
}
