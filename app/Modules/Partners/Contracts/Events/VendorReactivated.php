<?php

declare(strict_types=1);

namespace App\Modules\Partners\Contracts\Events;

use App\Support\Outbox\OutboxEvent;

/** A suspended vendor may sell again: products and locations come back as they were. */
final readonly class VendorReactivated implements OutboxEvent
{
    public const TYPE = 'partners.vendor_reactivated.v1';

    public function __construct(
        public string $vendorId,
        public string $cityId,
        public string $reactivatedAt,
    ) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array{vendor_id: string, city_id: string, reactivated_at: string} */
    public function payload(): array
    {
        return ['vendor_id' => $this->vendorId, 'city_id' => $this->cityId, 'reactivated_at' => $this->reactivatedAt];
    }
}
