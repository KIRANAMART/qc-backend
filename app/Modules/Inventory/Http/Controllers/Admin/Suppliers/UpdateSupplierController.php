<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Suppliers;

use App\Modules\Inventory\Application\Suppliers\DescribeSuppliers;
use App\Modules\Inventory\Application\Suppliers\UpdateSupplier;
use App\Modules\Inventory\Http\Requests\Admin\Suppliers\UpdateSupplierRequest;
use App\Modules\Inventory\Http\Resources\SupplierResource;

/**
 * @tags Suppliers
 */
final class UpdateSupplierController
{
    /**
     * Change a supplier.
     *
     * The whole form. Orders that were sent keep their prices and GST. 409 SUPPLIER_VERSION_CONFLICT, SUPPLIER_EXISTS. Needs
     * permission inventory.suppliers.edit.
     */
    public function __invoke(string $supplier, UpdateSupplierRequest $request, UpdateSupplier $update, DescribeSuppliers $describe): SupplierResource
    {
        return new SupplierResource($describe->many([$update(strtolower($supplier), $request->form(), $request->version())])[0]);
    }
}
