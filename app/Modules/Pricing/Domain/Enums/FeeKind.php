<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

/** Two sets of fees that are kept apart: a city can have its own delivery fee and still use the default for the rest. */
enum FeeKind: string
{
    case Delivery = 'delivery';
    /** Small cart fee and handling fee. */
    case Charges = 'charges';
}
