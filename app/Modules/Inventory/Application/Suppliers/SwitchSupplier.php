<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Domain\Models\Supplier;
use Illuminate\Support\Facades\DB;

/** POST .../suppliers/{supplier}/switch-off and /switch-on. Off: no order can be sent to it. Goods that are ordered still come in. */
final class SwitchSupplier
{
    public function __construct(
        private readonly SuppliersInScope $suppliers,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id, bool $active): Supplier
    {
        $this->suppliers->editableCities();

        return DB::transaction(function () use ($id, $active): Supplier {
            $supplier = $this->suppliers->query()->lockForUpdate()->findOrFail($id);
            if ($supplier->active !== $active) {
                $supplier->update(['active' => $active, 'version' => $supplier->version + 1, 'updated_by_name' => $this->staff->name()]);
                $this->audit->record('inventory', $active ? 'supplier.switched_on' : 'supplier.switched_off', 'supplier', $supplier->id, ['active' => ! $active], ['active' => $active]);
            }

            return $supplier;
        });
    }
}
