<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Receipts;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class ListExpectedRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all stores you look after.
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            // A number like PO-000046, or part of the supplier.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function storeId(): ?string
    {
        return $this->id('store_id');
    }

    public function words(): ?string
    {
        return $this->text('search');
    }

    public function rowsPerPage(): int
    {
        return $this->perPage();
    }
}
