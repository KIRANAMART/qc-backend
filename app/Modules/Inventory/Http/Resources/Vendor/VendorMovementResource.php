<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources\Vendor;

use App\Modules\Inventory\Application\VendorStock\SaveVendorCounts;
use App\Modules\Inventory\Application\VendorStock\VendorMovement;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Inventory\Domain\Models\VendorGoods;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A line of the stock history.
 *
 * @property VendorMovement $resource
 */
final class VendorMovementResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $movement = $this->resource->movement;

        return [
            'id' => $movement->id,
            'at' => $movement->created_at->toIso8601String(),
            // sale: packed for an order. return: came back. receive: new goods. adjust: the number was changed. The others only in our dark stores.
            'type' => $movement->type,
            /** @var 'by_hand'|'file'|'new_goods'|'taken_off'|'order'|'store' new_goods with pieces below 0 = taken back. store: by our staff. */
            'source' => match (true) {
                $movement->ref_type === 'order' => 'order',
                $this->resource->byUs() => 'store',
                $movement->ref_type === SaveVendorCounts::REF => 'by_hand',
                $movement->ref_type === StockFile::REF => 'file',
                $movement->ref_type === VendorGoods::REF => 'new_goods',
                default => 'taken_off',
            },
            /** @var string|null Of the order or the file, like SF-000012. */
            'number' => in_array($movement->ref_type, ['order', StockFile::REF], true) ? $movement->ref_number : null,
            /** @var string|null */
            'file_name' => $movement->ref_type === StockFile::REF ? $movement->note : null,
            // Below 0 = went out.
            'pieces' => $movement->quantity,
            // On the shelf after it, in this store.
            'on_hand_after' => $movement->balance_after,
            // One of our dark stores.
            'store_name' => $this->resource->storeName,
            /** @var string|null Somebody of your shop. Null = KiranaMart. */
            'by_name' => $this->resource->byUs() ? null : $movement->actor_name,
        ];
    }
}
