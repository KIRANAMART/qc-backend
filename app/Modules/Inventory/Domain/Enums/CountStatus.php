<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum CountStatus: string
{
    case Counting = 'counting';
    case ToReview = 'to_review';

    /** The stock is changed, or there was no difference. */
    case Finished = 'finished';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}
