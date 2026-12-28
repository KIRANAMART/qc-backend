<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderEventType;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** PUT /admin/v1/inventory/purchase-orders/{purchase_order}: the whole draft. A request for an approval is gone after it. */
final class UpdatePurchaseOrder
{
    public function __construct(
        private readonly LockOrder $orders,
        private readonly StoresInScope $stores,
        private readonly PlanLines $plan,
        private readonly WriteOrder $write,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id, OrderForm $form, int $version): PurchaseOrder
    {
        return DB::transaction(function () use ($id, $form, $version): PurchaseOrder {
            $order = $this->orders->draft($id, $version);
            $supplier = Supplier::query()->find($form->supplierId);
            // A draft of a supplier that was switched off can still be saved, only not sent.
            $problem = $form->supplierId === $order->supplier_id ? null : CheckSupplier::problem($supplier, $this->stores->one($order->store_id));
            if ($supplier === null || $problem !== null) {
                throw ValidationException::withMessages(['supplier_id' => $problem ?? 'This supplier does not exist.']);
            }
            $plan = ($this->plan)($supplier, $form->lines);
            if ($plan->problems !== []) {
                throw ValidationException::withMessages($plan->problems);
            }
            $before = $this->facts($order);
            $this->write->lines($order, $plan);
            $order->fill([
                'supplier_id' => $supplier->id, 'expected_on' => $form->expectedOn ?? $order->expected_on, 'note' => $form->note,
                'approval_asked_at' => null, 'approval_asked_by_name' => null, 'sent_back_reason' => null, 'version' => $version + 1,
            ])->save();
            $order->unsetRelation('supplier');
            $this->write->event($order, PurchaseOrderEventType::Edited);
            $this->audit->record('inventory', 'purchase_order.edited', 'purchase_order', $order->id, $before, $this->facts($order), cityId: $order->city_id, storeId: $order->store_id);

            return $order;
        });
    }

    /** @return array<string, mixed> */
    private function facts(PurchaseOrder $order): array
    {
        return ['supplier_id' => $order->supplier_id, 'expected_on' => $order->expected_on, 'note' => $order->note, 'products' => $order->lines()->count(), 'total_paise' => $order->totalPaise()];
    }
}
