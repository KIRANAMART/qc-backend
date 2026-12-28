<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Vendor;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class ListVendorMovementsRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // For stock in our dark stores: only this store.
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            // From meta.next_cursor.
            'cursor' => ['sometimes', 'nullable', 'string', 'max:500'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function storeId(): ?string
    {
        return $this->id('store_id');
    }

    public function size(): int
    {
        return $this->perPage();
    }
}
