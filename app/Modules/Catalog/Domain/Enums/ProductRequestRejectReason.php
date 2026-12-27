<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Why a product request was rejected (CAT-W3). The vendor sees it. */
enum ProductRequestRejectReason: string
{
    case PhotosNotUsable = 'photos_not_usable';
    case DetailsWrong = 'details_wrong';
    case NotAllowedToSell = 'not_allowed_to_sell';
    case OutsideCategories = 'outside_categories';
    case NeedsPrescription = 'needs_prescription';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PhotosNotUsable => 'Photos not usable',
            self::DetailsWrong => 'Details missing or wrong',
            self::NotAllowedToSell => 'Not allowed to sell',
            self::OutsideCategories => 'Outside our categories',
            self::NeedsPrescription => 'Needs a prescription',
            self::Other => 'Other',
        };
    }

    /** May the vendor fix it and send the product again? */
    public function canSendAgain(): bool
    {
        return in_array($this, [self::PhotosNotUsable, self::DetailsWrong, self::Other], true);
    }
}
