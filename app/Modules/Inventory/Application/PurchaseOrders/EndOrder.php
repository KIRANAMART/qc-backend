<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderEventType;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;

/** Closes or cancels an order by hand, inside a transaction. Never while somebody counts its goods. */
final class EndOrder
{
    public function __construct(
        private readonly LockOrder $orders,
        private readonly WriteOrder $write,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id, PurchaseOrderStatus $status, string $reason): PurchaseOrder
    {
        $order = $this->orders->one($id);
        // A sent order of which nothing came is cancelled, not closed: the supplier has to know.
        if (! $order->status->canBecome($status) || ($status === PurchaseOrderStatus::Closed && $order->status === PurchaseOrderStatus::Sent)) {
            throw PurchaseException::wrongStatus($order, $status);
        }
        $receipt = GoodsReceipt::query()->where('order_id', $order->id)->where('status', ReceiptStatus::Counting)->first();
        if ($receipt !== null) {
            throw PurchaseException::beingCounted($receipt);
        }
        $before = $order->status;
        $order->update(['status' => $status, 'ended_at' => now(), 'ended_by_name' => $this->staff->name(), 'end_reason' => $reason, 'version' => $order->version + 1]);
        $this->write->event($order, $status === PurchaseOrderStatus::Closed ? PurchaseOrderEventType::Closed : PurchaseOrderEventType::Cancelled, $reason);
        $this->audit->record('inventory', "purchase_order.{$status->value}", 'purchase_order', $order->id, ['status' => $before->value],
            ['status' => $status->value, 'number' => $order->displayNumber()], $reason, cityId: $order->city_id, storeId: $order->store_id);

        return $order;
    }
}
