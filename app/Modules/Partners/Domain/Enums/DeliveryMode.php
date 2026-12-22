<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/** Who brings the vendor's orders to the customer. */
enum DeliveryMode: string
{
    /** The vendor's own riders, from the shop. */
    case OwnDelivery = 'own_delivery';
    /** Our riders pick up at the shop; the vendor pays for it. */
    case CompanyDelivery = 'company_delivery';
    /** The vendor keeps stock in our dark store, we deliver. */
    case DarkStoreStock = 'dark_store_stock';

    public function label(): string
    {
        return match ($this) {
            self::OwnDelivery => 'Own delivery',
            self::CompanyDelivery => 'Company delivery',
            self::DarkStoreStock => 'Dark store stock',
        };
    }

    /** Orders leave from the vendor's shops, each with its own hours and delivery circle. */
    public function usesOwnLocations(): bool
    {
        return $this !== self::DarkStoreStock;
    }
}
