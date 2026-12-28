<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum CountLineFilter: string
{
    /** Not counted yet. */
    case Left = 'left';
    case Counted = 'counted';

    /** Only after counting, like the next one. */
    case Differences = 'differences';
    case AsExpected = 'as_expected';
}
