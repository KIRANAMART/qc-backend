<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\PurchaseOrders\OrderView;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Goods we order from one supplier for one store.
 *
 * @property OrderView $resource
 */
final class PurchaseOrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$order, $store] = [$this->resource->order, $this->resource->store];
        $supplier = $order->supplier;

        return [
            'id' => $order->id,
            /** @var string PO-000046 */
            'number' => $order->displayNumber(),
            /** @var array{id: string, number: string, name: string, email: string|null, active: bool} */
            'supplier' => ['id' => $supplier->id, 'number' => $supplier->displayNumber(), 'name' => $supplier->name, 'email' => $supplier->email, 'active' => $supplier->active],
            /** @var array{id: string, code: string, name: string} */
            'store' => ['id' => $store->id, 'code' => $store->code, 'name' => $store->name],
            /** @var PurchaseOrderStatus draft | sent | partly_received | closed | cancelled */
            'status' => $order->status,
            /** @var bool A draft that waits for somebody who may approve. */
            'to_approve' => $order->approval_asked_at !== null,
            // The day of the delivery is over and something is missing.
            'late' => $order->isLate(),
            'expected_on' => $order->expected_on,
            'note' => $order->note,
            'products' => $this->resource->products,
            'pieces' => $this->resource->pieces,
            'received_pieces' => $this->resource->receivedPieces,
            // Without GST.
            'goods_paise' => $order->goods_paise,
            'gst_paise' => $order->gst_paise,
            /** @var int */
            'total_paise' => $order->totalPaise(),
            /** @var string|null */
            'approval_asked_at' => $order->approval_asked_at?->toIso8601String(),
            'approval_asked_by_name' => $order->approval_asked_by_name,
            // Why the approver wants a change.
            'sent_back_reason' => $order->sent_back_reason,
            'approved_by_name' => $order->approved_by_name,
            /** @var string|null */
            'sent_at' => $order->sent_at?->toIso8601String(),
            'sent_by_name' => $order->sent_by_name,
            // Null = staff sent it themselves.
            'sent_to_email' => $order->sent_to_email,
            /** @var string|null Closed or cancelled. */
            'ended_at' => $order->ended_at?->toIso8601String(),
            'ended_by_name' => $order->ended_by_name,
            'end_reason' => $order->end_reason,
            'created_by_name' => $order->created_by_name,
            'created_at' => $order->created_at->toIso8601String(),
            // Send it back when you change or send the order.
            'version' => $order->version,
        ];
    }
}
