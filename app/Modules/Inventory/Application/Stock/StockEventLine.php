<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Domain\Models\StockItem;

/** One change in the event stock_changed, with the numbers of the item after it. */
final class StockEventLine
{
    /** @return array{store_id: string|null, location_id: string|null, vendor_id: string|null, listing_id: string|null, product_id: string, pack_size_id: string, movement_id: string|null, movement_type: string|null, quantity: int, on_hand: int, reserved: int, available: int, was_available: int} */
    public static function of(StockItem $item, int $wasAvailable, ?string $movementId = null, ?string $movementType = null, int $quantity = 0): array
    {
        return [
            'store_id' => $item->store_id, 'location_id' => $item->location_id, 'vendor_id' => $item->vendor_id, 'listing_id' => $item->listing_id,
            'product_id' => $item->product_id, 'pack_size_id' => $item->pack_size_id,
            'movement_id' => $movementId, 'movement_type' => $movementType, 'quantity' => $quantity,
            'on_hand' => $item->on_hand, 'reserved' => $item->reserved, 'available' => $item->available(), 'was_available' => $wasAvailable,
        ];
    }
}
