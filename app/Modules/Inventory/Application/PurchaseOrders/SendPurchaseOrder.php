<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderEventType;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;

/**
 * POST /admin/v1/inventory/purchase-orders/{purchase_order}/send. For a large order this is the approval too. The email goes
 * out as the last step: when the mail service refuses it, the order is still a draft.
 */
final class SendPurchaseOrder
{
    public function __construct(
        private readonly LockOrder $orders,
        private readonly CheckOrder $check,
        private readonly WriteOrder $write,
        private readonly EmailsPurchaseOrders $email,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    /** @param  bool  $byEmail  false = staff sent it themselves, for example in WhatsApp */
    public function __invoke(string $id, int $version, bool $byEmail): PurchaseOrder
    {
        return DB::transaction(function () use ($id, $version, $byEmail): PurchaseOrder {
            $order = $this->orders->draft($id, $version);
            $this->check->refresh($order);
            $large = $order->needsApproval();
            if ($large && ! $this->staff->can('inventory.purchase-orders.approve')) {
                throw PurchaseException::needsApproval();
            }
            $email = $byEmail ? $order->supplier->email : null;
            if ($byEmail && $email === null) {
                throw PurchaseException::notReady(['email' => "{$order->supplier->name} has no email address. Send the order in another way."]);
            }
            $order->fill([
                'status' => PurchaseOrderStatus::Sent, 'approval_asked_at' => null, 'sent_back_reason' => null, 'approved_by_name' => $large ? $this->staff->name() : null,
                'sent_at' => now(), 'sent_by_name' => $this->staff->name(), 'sent_to_email' => $email, 'version' => $version + 1,
            ])->save();
            $this->write->event($order, PurchaseOrderEventType::Sent, $email);
            $this->audit->record('inventory', 'purchase_order.sent', 'purchase_order', $order->id, ['status' => PurchaseOrderStatus::Draft->value],
                ['status' => PurchaseOrderStatus::Sent->value, 'number' => $order->displayNumber(), 'total_paise' => $order->totalPaise(), 'by_email' => $byEmail, 'approved' => $large], cityId: $order->city_id, storeId: $order->store_id);
            if ($email !== null) {
                $this->email->send($order, $email);
            }

            return $order;
        });
    }
}
