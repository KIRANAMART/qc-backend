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
}
