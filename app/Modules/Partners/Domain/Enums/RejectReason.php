<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/** Why an application was rejected. The vendor sees it, the internal note never. */
enum RejectReason: string
{
    case FakeDocument = 'fake_document';
    case NotEligible = 'not_eligible';
    case DuplicateApplication = 'duplicate_application';
    case CityNotPlanned = 'city_not_planned';
    case VendorWithdrew = 'vendor_withdrew';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::FakeDocument => 'Fake or altered document',
            self::NotEligible => 'Not eligible to sell',
            self::DuplicateApplication => 'Duplicate application',
            self::CityNotPlanned => 'City not planned',
            self::VendorWithdrew => 'Vendor withdrew',
            self::Other => 'Other',
        };
    }

    public function needsNote(): bool
    {
        return $this === self::FakeDocument || $this === self::Other;
    }
}
