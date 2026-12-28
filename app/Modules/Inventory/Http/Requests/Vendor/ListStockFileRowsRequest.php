<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Vendor;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class ListStockFileRowsRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // problems: left out. look_again: changed since the download, or more than 500 on top. changes: everything that is or will be saved.
            'show' => ['sometimes', 'in:problems,look_again,changes'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function show(): ?string
    {
        return $this->text('show');
    }

    public function size(): int
    {
        return $this->perPage();
    }
}
