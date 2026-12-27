<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

enum RuleMethod: string
{
    /** Percent on top of the buying cost. Without a buying cost the price is the MRP. */
    case Markup = 'markup';

    /** Percent below the MRP. */
    case OffMrp = 'off_mrp';
}
