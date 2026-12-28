<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Suppliers;

use App\Modules\Inventory\Application\Suppliers\CreateSupplier;
use App\Modules\Inventory\Application\Suppliers\DescribeSuppliers;
use App\Modules\Inventory\Http\Requests\Admin\Suppliers\SaveSupplierRequest;
use App\Modules\Inventory\Http\Resources\SupplierResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Suppliers
 */
final class CreateSupplierController
{
    /**
     * Add a supplier.
     *
     * Staff of a city add it for their own cities. 409 SUPPLIER_EXISTS with the supplier that has this GSTIN. 403
     * SUPPLIER_NEEDS_CITY_SCOPE for staff of single stores. Needs permission inventory.suppliers.create.
     *
     * @status 201
     */
    public function __invoke(SaveSupplierRequest $request, CreateSupplier $create, DescribeSuppliers $describe): JsonResponse
    {
        return (new SupplierResource($describe->many([$create($request->form())])[0]))->response()->setStatusCode(201);
    }
}
