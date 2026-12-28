<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Suppliers;

use App\Modules\Inventory\Application\Suppliers\DescribeSuppliers;
use App\Modules\Inventory\Application\Suppliers\SwitchSupplier;
use App\Modules\Inventory\Http\Resources\SupplierResource;

/**
 * @tags Suppliers
 */
final class SwitchOffSupplierController
{
    /**
     * Switch a supplier off.
     *
     * No order can be sent to it any more. Goods that are ordered still come in, and drafts stay. Needs permission
     * inventory.suppliers.edit.
     */
    public function __invoke(string $supplier, SwitchSupplier $switch, DescribeSuppliers $describe): SupplierResource
    {
        return new SupplierResource($describe->many([$switch(strtolower($supplier), false)])[0]);
    }
}
