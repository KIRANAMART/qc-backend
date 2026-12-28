<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Suppliers;

use App\Modules\Inventory\Application\Suppliers\ShowSupplier;
use App\Modules\Inventory\Http\Resources\SupplierDetailResource;

/**
 * @tags Suppliers
 */
final class ShowSupplierController
{
    /**
     * Show a supplier.
     *
     * With how well it delivers and what we bought last. Needs permission inventory.suppliers.view.
     */
    public function __invoke(string $supplier, ShowSupplier $show): SupplierDetailResource
    {
        return new SupplierDetailResource($show(strtolower($supplier)));
    }
}
