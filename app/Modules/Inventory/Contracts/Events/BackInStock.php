<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Events;

use App\Support\Outbox\OutboxEvent;

/**
 * "Notify me" (KAN-538): a pack size can be bought again, and these customers asked for one message. Engagement (KAN-89) sends it.
 * One event for a pack size and a store, more only with over 1,000 customers. Everybody in it gets no second one.
 */
final readonly class BackInStock implements OutboxEvent
{
    public const TYPE = 'inventory.back_in_stock.v1';

    public const PER_EVENT = 1000;

    /**
     * @param  string  $storeId  our store that serves the customers; the seller can be a vendor
     * @param  list<array{alert_id: string, customer_id: string, channel: 'sms'|'email', place_name: string|null}>  $alerts  look up the number or address when you send
     */
    public function __construct(
        public string $packSizeId,
        public string $productId,
        public string $storeId,
        public string $cityId,
        public array $alerts,
    ) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array{pack_size_id: string, product_id: string, store_id: string, city_id: string, alerts: list<array{alert_id: string, customer_id: string, channel: 'sms'|'email', place_name: string|null}>} */
    public function payload(): array
    {
        return ['pack_size_id' => $this->packSizeId, 'product_id' => $this->productId, 'store_id' => $this->storeId, 'city_id' => $this->cityId, 'alerts' => $this->alerts];
    }
}
