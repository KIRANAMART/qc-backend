<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum StockFileRowStatus: string
{
    /** Has a problem, so it is not saved. */
    case LeftOut = 'left_out';
    case Unchanged = 'unchanged';
    /** Fine, waits to be saved. */
    case Checked = 'checked';
    case Saved = 'saved';
}
