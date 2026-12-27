<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Where a product request of a vendor stands. Only a waiting one can change, and only once. */
enum ProductRequestStatus: string
{
    case Waiting = 'waiting';
    case Approved = 'approved';
    case Rejected = 'rejected';
    /** The vendor took it back. */
    case Withdrawn = 'withdrawn';
}
