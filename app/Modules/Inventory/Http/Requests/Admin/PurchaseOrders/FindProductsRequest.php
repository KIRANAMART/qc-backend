<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class FindProductsRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'store_id' => ['required', 'ulid'],
            'supplier_id' => ['required', 'ulid'],
            // Part of the name or brand, or the start of a SKU or barcode. Up to 20 are found.
            'search' => ['required_without:pack_size_ids', 'nullable', 'string', 'max:100'],
            // Or these, for example from the low stock page.
            'pack_size_ids' => ['sometimes', 'nullable', 'list', 'max:'.config('inventory.purchase_orders.max_lines')],
            'pack_size_ids.*' => ['ulid'],
        ];
    }

    public function storeId(): string
    {
        return (string) $this->id('store_id');
    }

    public function supplierId(): string
    {
        return (string) $this->id('supplier_id');
    }

    /** @return list<string> */
    public function packSizeIds(): array
    {
        return $this->ids('pack_size_ids');
    }

    public function words(): ?string
    {
        return $this->text('search');
    }
}
