<?php

declare(strict_types=1);

namespace App\Modules\Partners\Contracts\Events;

use App\Support\Outbox\OutboxEvent;

/** An application was approved: the vendor and its owner login exist now. No contact, tax or bank data. */
final readonly class VendorApproved implements OutboxEvent
{
    public const TYPE = 'partners.vendor_approved.v1';

    public function __construct(
        public string $vendorId,
        public string $applicationId,
        public string $ownerUserId,
        public string $cityId,
        public string $deliveryMode,
        public string $approvedAt,
    ) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array{vendor_id: string, application_id: string, owner_user_id: string, city_id: string, delivery_mode: string, approved_at: string} */
    public function payload(): array
    {
        return [
            'vendor_id' => $this->vendorId,
            'application_id' => $this->applicationId,
            'owner_user_id' => $this->ownerUserId,
            'city_id' => $this->cityId,
            'delivery_mode' => $this->deliveryMode,
            'approved_at' => $this->approvedAt,
        ];
    }
}
