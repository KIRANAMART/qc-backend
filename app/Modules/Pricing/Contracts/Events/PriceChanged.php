<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Events;

use App\Support\Outbox\OutboxEvent;

/**
 * The ticket's "price.changed": prices of our stores or of vendors changed. Up to 100 changes in one event. A listing or
 * store without an old price had none before, so it can go on sale now.
 */
final readonly class PriceChanged implements OutboxEvent
{
    public const TYPE = 'pricing.price_changed.v1';

    public const PER_EVENT = 100;

    /** @param  list<array{store_id: string|null, listing_id: string|null, vendor_id: string|null, product_id: string, pack_size_id: string, old_price_paise: int|null, new_price_paise: int, mrp_paise: int, source: string}>  $changes */
    public function __construct(public array $changes) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array{changes: list<array{store_id: string|null, listing_id: string|null, vendor_id: string|null, product_id: string, pack_size_id: string, old_price_paise: int|null, new_price_paise: int, mrp_paise: int, source: string}>} */
    public function payload(): array
    {
        return ['changes' => $this->changes];
    }
}
