<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Suppliers;

use App\Modules\Inventory\Application\Suppliers\DescribeSuppliers;
use App\Modules\Inventory\Application\Suppliers\SwitchSupplier;
use App\Modules\Inventory\Http\Resources\SupplierResource;

/**
 * @tags Suppliers
 */
final class SwitchOnSupplierController
{
    /**
     * Switch a supplier on again.
     *
     * Orders can be sent to it again. Needs permission
     * inventory.suppliers.edit.
     */
    public function __invoke(string $supplier, SwitchSupplier $switch, DescribeSuppliers $describe): SupplierResource
    {
        return new SupplierResource($describe->many([$switch(strtolower($supplier), true)])[0]);
    }
}
