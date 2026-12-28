<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

/** What the value of a piece comes from. */
enum ValueBasis: string
{
    case Cost = 'cost';

    /** The buying cost is not known. */
    case Mrp = 'mrp';
}
