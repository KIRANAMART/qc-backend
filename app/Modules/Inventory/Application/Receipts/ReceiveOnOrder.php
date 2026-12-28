<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Inventory\Application\PurchaseOrders\WriteOrder;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderEventType;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\GoodsReceiptLine;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;

/** What a finished receipt changes on its order: the pieces that came, and the status. */
final class ReceiveOnOrder
{
    public function __construct(
        private readonly WriteOrder $write,
        private readonly CurrentStaffMember $staff,
    ) {}

    /** @param  list<GoodsReceiptLine>  $kept */
    public function __invoke(PurchaseOrder $order, GoodsReceipt $receipt, array $kept, bool $moreToCome): void
    {
        foreach ($kept as $line) {
            $line->orderLine->update(['received_pieces' => $line->orderLine->received_pieces + $line->kept()]);
        }
        $status = $moreToCome ? PurchaseOrderStatus::PartlyReceived : PurchaseOrderStatus::Closed;
        if (! $order->status->canBecome($status)) {
            throw PurchaseException::wrongStatus($order, PurchaseOrderStatus::PartlyReceived);
        }
        $reason = $receipt->rest_comes_later === false ? 'The rest does not come.' : null;
        $order->fill(['status' => $status, 'version' => $order->version + 1]);
        $this->write->event($order, PurchaseOrderEventType::Received, $receipt->displayNumber());
        if (! $moreToCome) {
            $order->fill(['ended_at' => now(), 'ended_by_name' => $this->staff->name(), 'end_reason' => $reason]);
            $this->write->event($order, PurchaseOrderEventType::Closed, $reason);
        }
        $order->save();
    }
}
