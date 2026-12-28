<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use Illuminate\Support\Facades\DB;

/** DELETE /admin/v1/inventory/purchase-orders/{purchase_order}: drafts only. The number is not used again. */
final class DeletePurchaseOrder
{
    public function __construct(
        private readonly LockOrder $orders,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id): void
    {
        DB::transaction(function () use ($id): void {
            $order = $this->orders->one($id);
            if ($order->status !== PurchaseOrderStatus::Draft) {
                throw PurchaseException::notDraft($order);
            }
            $this->audit->record('inventory', 'purchase_order.deleted', 'purchase_order', $order->id,
                ['number' => $order->displayNumber(), 'total_paise' => $order->totalPaise()], cityId: $order->city_id, storeId: $order->store_id);
            $order->delete();
        });
    }
}
