<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Receipts\ExpectedDelivery;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Goods a supplier still has to bring. Without money: whoever counts does not need it.
 *
 * @property ExpectedDelivery $resource
 */
final class ExpectedDeliveryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$order, $store, $receipt] = [$this->resource->order, $this->resource->store, $this->resource->receipt];

        return [
            'purchase_order_id' => $order->id,
            /** @var string PO-000046 */
            'number' => $order->displayNumber(),
            /** @var PurchaseOrderStatus sent | partly_received */
            'status' => $order->status,
            /** @var array{id: string, name: string, phone: string} */
            'supplier' => ['id' => $order->supplier_id, 'name' => $order->supplier->name, 'phone' => $order->supplier->phone],
            /** @var array{id: string, code: string, name: string} */
            'store' => ['id' => $store->id, 'code' => $store->code, 'name' => $store->name],
            'expected_on' => $order->expected_on,
            'late' => $order->isLate(),
            // Still to come.
            'products' => $this->resource->products,
            'pieces' => $this->resource->pieces,
            /** @var array{id: string, number: string, started_by_name: string, started_at: string}|null Somebody is counting already. */
            'receipt' => $receipt === null ? null : ['id' => $receipt->id, 'number' => $receipt->displayNumber(), 'started_by_name' => $receipt->started_by_name, 'started_at' => $receipt->created_at->toIso8601String()],
        ];
    }
}
