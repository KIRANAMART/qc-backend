<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use Illuminate\Support\Facades\DB;

/** DELETE /admin/v1/inventory/suppliers/{supplier}: only one that never had an order, for example a typing mistake. */
final class DeleteSupplier
{
    public function __construct(
        private readonly SuppliersInScope $suppliers,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id): void
    {
        $this->suppliers->editableCities();
        DB::transaction(function () use ($id): void {
            $supplier = $this->suppliers->query()->lockForUpdate()->findOrFail($id);
            if ($supplier->orders()->exists()) {
                throw PurchaseException::supplierHasOrders();
            }
            $this->audit->record('inventory', 'supplier.deleted', 'supplier', $supplier->id, ['number' => $supplier->displayNumber(), 'name' => $supplier->name]);
            $supplier->delete();
        });
    }
}
