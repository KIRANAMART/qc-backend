<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Customer;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class ListAvailabilityRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pack_size_ids' => ['required', 'list', 'max:'.config('inventory.shop.max_sizes')],
            'pack_size_ids.*' => ['required', 'ulid'],
        ];
    }

    /** @return list<string> */
    public function packSizeIds(): array
    {
        return $this->ids('pack_size_ids');
    }
}
