<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Vendor;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class AddVendorGoodsRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Added to what is there at this moment.
            'pieces' => ['required', 'integer', 'min:1', 'max:'.(int) config('inventory.vendor_stock.max_pieces')],
            // true = also take the sold out mark away.
            'sell_again' => ['sometimes', 'boolean'],
            // A new one for each delivery. Sent twice, the goods are added once.
            'idempotency_key' => ['required', 'string', 'max:64'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['pieces.*' => 'Type a whole number from 1 to 99,999.'];
    }
}
