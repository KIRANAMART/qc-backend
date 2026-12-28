<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum AdjustmentReason: string
{
    case Damaged = 'damaged';
    case Expired = 'expired';

    /** Stolen or lost. */
    case Missing = 'missing';
    case Found = 'found';

    /** A typing mistake. The only one that goes both ways and needs a note. */
    case Correction = 'correction';

    public function movement(): MovementType
    {
        return match ($this) {
            self::Damaged => MovementType::Damage,
            self::Expired => MovementType::Expiry,
            self::Missing => MovementType::Missing,
            self::Found => MovementType::Found,
            self::Correction => MovementType::Adjust,
        };
    }
}
