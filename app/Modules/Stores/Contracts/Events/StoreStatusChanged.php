<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Events;

use App\Support\Outbox\OutboxEvent;

/**
 * A store was opened or closed by hand. Consumers: carts ("Store closed" at checkout), notifications.
 * The staff note is left out on purpose: it is for staff only.
 */
final readonly class StoreStatusChanged implements OutboxEvent
{
    public const TYPE = 'stores.store_status_changed.v1';

    public function __construct(
        public string $storeId,
        public string $cityId,
        public string $code,
        public string $from,
        public string $to,
        public ?string $reason,
        public string $changedAt,
    ) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array{store_id: string, city_id: string, code: string, from: string, to: string, reason: string|null, changed_at: string} */
    public function payload(): array
    {
        return [
            'store_id' => $this->storeId,
            'city_id' => $this->cityId,
            'code' => $this->code,
            'from' => $this->from,
            'to' => $this->to,
            'reason' => $this->reason,
            'changed_at' => $this->changedAt,
        ];
    }
}
