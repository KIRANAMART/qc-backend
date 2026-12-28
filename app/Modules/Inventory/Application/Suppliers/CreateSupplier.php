<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Domain\Models\Supplier;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/inventory/suppliers */
final class CreateSupplier
{
    public function __construct(
        private readonly SuppliersInScope $suppliers,
        private readonly SaveSupplierCities $cities,
        private readonly GstinIsFree $gstin,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(SupplierForm $form): Supplier
    {
        $this->suppliers->editableCities();

        return $this->gstin->guard($form, null, fn (): Supplier => DB::transaction(function () use ($form): Supplier {
            $supplier = Supplier::query()->create([...$form->fields, 'created_by_name' => $this->staff->name(), 'updated_by_name' => $this->staff->name()])->refresh();
            $cities = ($this->cities)($supplier, $form->cityIds);
            $this->audit->record('inventory', 'supplier.created', 'supplier', $supplier->id, after: ['number' => $supplier->displayNumber(), ...$form->fields, 'city_ids' => $cities]);

            return $supplier;
        }));
    }
}
