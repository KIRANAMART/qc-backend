<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Vendor;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class ListStockFilesRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function size(): int
    {
        return $this->perPage();
    }
}
