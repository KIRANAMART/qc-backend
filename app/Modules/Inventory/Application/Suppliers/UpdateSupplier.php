<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Models\Supplier;
use Illuminate\Support\Facades\DB;

/** PUT /admin/v1/inventory/suppliers/{supplier}. Orders that were sent keep their prices and GST. */
final class UpdateSupplier
{
    public function __construct(
        private readonly SuppliersInScope $suppliers,
        private readonly SaveSupplierCities $cities,
        private readonly GstinIsFree $gstin,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id, SupplierForm $form, int $version): Supplier
    {
        $this->suppliers->editableCities();

        return $this->gstin->guard($form, $id, fn (): Supplier => DB::transaction(function () use ($id, $form, $version): Supplier {
            $supplier = $this->suppliers->query()->lockForUpdate()->findOrFail($id);
            if ($supplier->version !== $version) {
                throw PurchaseException::supplierChangedByOthers($supplier);
            }
            $before = [...$supplier->only(array_keys($form->fields)), 'city_ids' => $supplier->cities()->orderBy('city_id')->pluck('city_id')->all()];
            $cities = ($this->cities)($supplier, $form->cityIds);
            $supplier->update([...$form->fields, 'version' => $version + 1, 'updated_by_name' => $this->staff->name()]);
            $this->audit->record('inventory', 'supplier.updated', 'supplier', $supplier->id, $before, [...$form->fields, 'city_ids' => $cities]);

            return $supplier;
        }));
    }
}
