<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Suppliers;

use App\Modules\Inventory\Application\Suppliers\DeleteSupplier;
use Illuminate\Http\Response;

/**
 * @tags Suppliers
 */
final class DeleteSupplierController
{
    /**
     * Delete a supplier.
     *
     * Only one that never had a purchase order, else 409 SUPPLIER_HAS_ORDERS. Needs permission inventory.suppliers.delete.
     */
    public function __invoke(string $supplier, DeleteSupplier $delete): Response
    {
        $delete(strtolower($supplier));

        return response()->noContent();
    }
}
