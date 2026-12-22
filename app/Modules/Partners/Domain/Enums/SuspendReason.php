<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/** Why staff suspended a vendor. The vendor sees it, the internal note never. */
enum SuspendReason: string
{
    case FoodSafety = 'food_safety';
    case LicenceExpired = 'licence_expired';
    case WrongProducts = 'wrong_products';
    case BadService = 'bad_service';
    case PaymentConcern = 'payment_concern';
    case VendorAsked = 'vendor_asked';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::FoodSafety => 'Food safety',
            self::LicenceExpired => 'Licence expired',
            self::WrongProducts => 'Fake or wrong products',
            self::BadService => 'Too many cancelled or late orders',
            self::PaymentConcern => 'Payment or fraud concern',
            self::VendorAsked => 'Vendor asked to pause',
            self::Other => 'Other',
        };
    }
}
