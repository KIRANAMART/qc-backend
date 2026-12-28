<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Receipts\ReceiptView;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One delivery of a purchase order.
 *
 * @property ReceiptView $resource
 */
final class GoodsReceiptResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$receipt, $store] = [$this->resource->receipt, $this->resource->store];

        return [
            'id' => $receipt->id,
            /** @var string GR-000037 */
            'number' => $receipt->displayNumber(),
            /** @var ReceiptStatus counting | finished | thrown_away */
            'status' => $receipt->status,
            /** @var array{id: string, number: string} */
            'purchase_order' => ['id' => $receipt->order_id, 'number' => $receipt->order->displayNumber()],
            /** @var array{id: string, name: string} */
            'supplier' => ['id' => $receipt->supplier_id, 'name' => $receipt->supplier->name],
            /** @var array{id: string, code: string, name: string} */
            'store' => ['id' => $store->id, 'code' => $store->code, 'name' => $store->name],
            'products' => $this->resource->products,
            'counted_products' => $this->resource->countedProducts,
            // Taken in, or counted so far.
            'pieces' => $this->resource->keptPieces,
            'refused_pieces' => $this->resource->refusedPieces,
            'invoice_number' => $receipt->invoice_number,
            'invoice_date' => $receipt->invoice_date,
            'invoice_total_paise' => $receipt->invoice_total_paise,
            // What came, at the prices of the order with GST. Null until it is finished.
            'value_paise' => $receipt->value_paise,
            /** @var int|null Invoice minus value. Only a hint for whoever pays the invoice. Null without both, or up to 1 rupee. */
            'invoice_difference_paise' => $this->difference(),
            // Null = all came, or it is not finished.
            'rest_comes_later' => $receipt->rest_comes_later,
            'started_by_name' => $receipt->started_by_name,
            'started_at' => $receipt->created_at->toIso8601String(),
            'ended_by_name' => $receipt->ended_by_name,
            /** @var string|null */
            'ended_at' => $receipt->ended_at?->toIso8601String(),
        ];
    }

    private function difference(): ?int
    {
        $receipt = $this->resource->receipt;
        $difference = $receipt->invoice_total_paise === null || $receipt->value_paise === null ? 0 : $receipt->invoice_total_paise - $receipt->value_paise;

        return abs($difference) > 100 ? $difference : null;
    }
}
