<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum AdjustmentStatus: string
{
    /** The stock is changed. */
    case Saved = 'saved';

    /** Somebody else has to approve it. Pieces to take out are reserved until then. */
    case Waiting = 'waiting';
    case Rejected = 'rejected';

    /** Was saved, and a second movement took it back. */
    case Reversed = 'reversed';
}
