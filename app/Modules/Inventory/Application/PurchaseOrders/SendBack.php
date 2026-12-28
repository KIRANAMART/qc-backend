<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderEventType;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;

/** POST .../purchase-orders/{purchase_order}/send-back: the approver wants something changed first. */
final class SendBack
{
    public function __construct(
        private readonly LockOrder $orders,
        private readonly WriteOrder $write,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id, string $reason): PurchaseOrder
    {
        return DB::transaction(function () use ($id, $reason): PurchaseOrder {
            $order = $this->orders->one($id);
            if ($order->approval_asked_at === null) {
                throw PurchaseException::notWaiting($order);
            }
            $order->update(['approval_asked_at' => null, 'approval_asked_by_name' => null, 'sent_back_reason' => $reason, 'version' => $order->version + 1]);
            $this->write->event($order, PurchaseOrderEventType::SentBack, $reason);
            $this->audit->record('inventory', 'purchase_order.sent_back', 'purchase_order', $order->id, after: ['number' => $order->displayNumber()], reason: $reason, cityId: $order->city_id, storeId: $order->store_id);

            return $order;
        });
    }
}
