<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\ProductGroup;

/** The edit form: only what may change without new documents. */
final readonly class VendorData
{
    /** @param  non-empty-list<ProductGroup>  $sells */
    public function __construct(
        public string $shopName,
        public array $sells,
        public string $contactPhone,
        public string $contactEmail,
        public DeliveryMode $deliveryMode,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'shop_name' => $this->shopName,
            'sells' => $this->sells,
            'contact_phone' => $this->contactPhone,
            'contact_email' => $this->contactEmail,
            'delivery_mode' => $this->deliveryMode,
        ];
    }
}
