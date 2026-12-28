<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Ledger\MovementView;
use App\Modules\Inventory\Domain\Enums\MovementType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of the ledger. It can't be changed or deleted.
 *
 * @property MovementView $resource
 */
final class StockMovementResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$movement, $store, $packSize] = [$this->resource->movement, $this->resource->store, $this->resource->packSize];

        return [
            'id' => $movement->id,
            'created_at' => $movement->created_at->toIso8601String(),
            /** @var array{id: string, code: string, name: string} */
            'store' => ['id' => $store->id, 'code' => $store->code, 'name' => $store->name],
            'stock_item_id' => $movement->stock_item_id,
            'product_id' => $movement->product_id,
            'pack_size_id' => $movement->pack_size_id,
            /** @var string|null "Toned milk, 500 ml". Null = removed from the catalog. */
            'product' => $packSize?->label(),
            /** @var string|null */
            'sku' => $packSize?->sku,
            /** @var MovementType receive | sale | return | damage | expiry | missing | found | adjust | count | reversal */
            'type' => $movement->type,
            // Below 0 = went out.
            'quantity' => $movement->quantity,
            // On hand after it.
            'balance_after' => $movement->balance_after,
            /** @var array{type: string, id: string, number: string} What it belongs to: adjustment, count or receipt, later order. */
            'reference' => ['type' => $movement->ref_type, 'id' => $movement->ref_id, 'number' => $movement->ref_number],
            // The batch the pieces belong to. Null for movements before KAN-501, and without a number when nobody knows it.
            'batch_id' => $movement->batch_id,
            'batch_number' => $movement->batch_number,
            'actor_id' => $movement->actor_id,
            // Null = the system.
            'actor_name' => $movement->actor_name,
            'approved_by_name' => $movement->approved_by_name,
            'note' => $movement->note,
        ];
    }
}
