<?php

declare(strict_types=1);

namespace App\Modules\Partners\Contracts\Events;

use App\Support\Outbox\OutboxEvent;

/** Staff stopped a vendor: hide its products and locations, take no new orders. Placed orders go on. */
final readonly class VendorSuspended implements OutboxEvent
{
    public const TYPE = 'partners.vendor_suspended.v1';

    public function __construct(
        public string $vendorId,
        public string $cityId,
        public string $reason,
        public string $suspendedAt,
    ) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array{vendor_id: string, city_id: string, reason: string, suspended_at: string} */
    public function payload(): array
    {
        return ['vendor_id' => $this->vendorId, 'city_id' => $this->cityId, 'reason' => $this->reason, 'suspended_at' => $this->suspendedAt];
    }
}
