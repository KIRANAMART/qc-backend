<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderEventType;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\Supplier;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** POST /admin/v1/inventory/purchase-orders: a draft. Nothing goes to the supplier yet. */
final class CreatePurchaseOrder
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly PlanLines $plan,
        private readonly WriteOrder $write,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $storeId, OrderForm $form, string $idempotencyKey): PurchaseOrder
    {
        $store = $this->stores->one($storeId);
        $before = $this->before($idempotencyKey);
        if ($before !== null) {
            return $before->store_id === $storeId ? $before : throw PurchaseException::keyReused();
        }
        $supplier = Supplier::query()->find($form->supplierId);
        $problem = CheckSupplier::problem($supplier, $store);
        if ($supplier === null || $problem !== null) {
            throw ValidationException::withMessages(['supplier_id' => $problem]);
        }
        $plan = ($this->plan)($supplier, $form->lines);
        if ($plan->problems !== []) {
            throw ValidationException::withMessages($plan->problems);
        }

        try {
            return DB::transaction(function () use ($store, $supplier, $form, $plan, $idempotencyKey): PurchaseOrder {
                $order = PurchaseOrder::query()->create([
                    'supplier_id' => $supplier->id, 'store_id' => $store->id, 'city_id' => $store->cityId,
                    'expected_on' => $form->expectedOn ?? IndianDay::in($supplier->lead_days), 'note' => $form->note,
                    'idempotency_key' => $idempotencyKey, 'created_by_id' => $this->staff->id(), 'created_by_name' => $this->staff->name(),
                ])->refresh();
                $this->write->lines($order, $plan);
                $order->save();
                $this->write->event($order, PurchaseOrderEventType::Created);
                $this->audit->record('inventory', 'purchase_order.created', 'purchase_order', $order->id,
                    after: ['number' => $order->displayNumber(), 'supplier' => $supplier->name, 'products' => count($plan->rows), 'total_paise' => $order->totalPaise()], cityId: $order->city_id, storeId: $order->store_id);

                return $order;
            });
        } catch (UniqueConstraintViolationException) {
            // A second tap on "Save" at the same moment.
            return $this->before($idempotencyKey) ?? throw PurchaseException::keyReused();
        }
    }

    private function before(string $idempotencyKey): ?PurchaseOrder
    {
        return PurchaseOrder::query()->where('created_by_id', $this->staff->id())->where('idempotency_key', $idempotencyKey)->first();
    }
}
