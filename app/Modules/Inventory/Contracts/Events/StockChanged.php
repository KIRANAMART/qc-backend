<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Events;

use App\Support\Outbox\OutboxEvent;

/**
 * The ticket's "stock.changed": pieces came in, went out, or were reserved or freed. Up to 100 changes in one event. When
 * was_available is 0 and available is not, the product is back in the shop, and the other way round it is sold out.
 */
final readonly class StockChanged implements OutboxEvent
{
    public const TYPE = 'inventory.stock_changed.v1';

    public const PER_EVENT = 100;

    /** @param  list<array{store_id: string, vendor_id: string|null, product_id: string, pack_size_id: string, movement_id: string|null, movement_type: string|null, quantity: int, on_hand: int, reserved: int, available: int, was_available: int}>  $changes  without a movement only the reserved pieces changed */
    public function __construct(public array $changes) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array{changes: list<array{store_id: string, vendor_id: string|null, product_id: string, pack_size_id: string, movement_id: string|null, movement_type: string|null, quantity: int, on_hand: int, reserved: int, available: int, was_available: int}>} */
    public function payload(): array
    {
        return ['changes' => $this->changes];
    }
}
