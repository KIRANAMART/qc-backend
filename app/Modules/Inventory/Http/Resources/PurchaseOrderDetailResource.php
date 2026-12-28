<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\PurchaseOrders\OrderDetail;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\PurchaseOrderEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The page of a purchase order.
 *
 * @property OrderDetail $resource
 */
final class PurchaseOrderDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'order' => new PurchaseOrderResource($this->resource->view),
            'lines' => PurchaseOrderLineResource::collection($this->resource->lines),
            /** @var list<array{type: 'created'|'edited'|'approval_asked'|'sent_back'|'sent'|'received'|'closed'|'cancelled', note: string|null, actor_name: string|null, at: string}> Oldest first. */
            'history' => array_map(fn (PurchaseOrderEvent $event): array => [
                'type' => $event->type->value, 'note' => $event->note, 'actor_name' => $event->actor_name, 'at' => $event->created_at->toIso8601String(),
            ], $this->resource->events),
            /** @var list<array{id: string, number: string, status: 'counting'|'finished', invoice_number: string|null, value_paise: int|null, started_by_name: string, ended_at: string|null}> */
            'receipts' => array_map(fn (GoodsReceipt $receipt): array => [
                'id' => $receipt->id, 'number' => $receipt->displayNumber(), 'status' => $receipt->status->value, 'invoice_number' => $receipt->invoice_number,
                'value_paise' => $receipt->value_paise, 'started_by_name' => $receipt->started_by_name, 'ended_at' => $receipt->ended_at?->toIso8601String(),
            ], $this->resource->receipts),
            // Worth less than the smallest order of the supplier. Only a warning.
            'below_minimum' => $this->resource->belowMinimum,
            // False = it is so large that you have to ask for an approval.
            'can_send' => $this->resource->canSend,
            /** @var int With GST. */
            'approval_above_paise' => (int) config('inventory.purchase_orders.approval_above_paise'),
        ];
    }
}
