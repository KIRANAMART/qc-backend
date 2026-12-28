<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderEventType;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;

/** POST .../purchase-orders/{purchase_order}/ask-for-approval: it stays a draft and shows up under "To approve". */
final class AskForApproval
{
    public function __construct(
        private readonly LockOrder $orders,
        private readonly CheckOrder $check,
        private readonly WriteOrder $write,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id, int $version): PurchaseOrder
    {
        return DB::transaction(function () use ($id, $version): PurchaseOrder {
            $order = $this->orders->draft($id, $version);
            $this->check->refresh($order);
            if (! $order->needsApproval()) {
                throw PurchaseException::noApprovalNeeded();
            }
            if ($order->approval_asked_at === null) {
                $order->fill(['approval_asked_at' => now(), 'approval_asked_by_name' => $this->staff->name(), 'sent_back_reason' => null, 'version' => $version + 1])->save();
                $this->write->event($order, PurchaseOrderEventType::ApprovalAsked);
                $this->audit->record('inventory', 'purchase_order.approval_asked', 'purchase_order', $order->id,
                    after: ['number' => $order->displayNumber(), 'total_paise' => $order->totalPaise()], cityId: $order->city_id, storeId: $order->store_id);
            }

            return $order;
        });
    }
}
