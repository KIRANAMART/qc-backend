<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Suppliers;

use App\Modules\Inventory\Application\Suppliers\SupplierFilters;
use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class ListSuppliersRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Part of the name or GSTIN, a number like SU-000001, or at least 4 digits of the mobile number.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Only those that deliver there.
            'city_id' => ['sometimes', 'nullable', 'ulid'],
            // Default: all.
            'status' => ['sometimes', 'nullable', 'in:active,switched_off'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): SupplierFilters
    {
        $status = $this->text('status');

        return new SupplierFilters($this->text('search'), $this->id('city_id'), $status === null ? null : $status === 'active', $this->perPage());
    }
}
