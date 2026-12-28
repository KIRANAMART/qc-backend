<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum PurchaseOrderTab: string
{
    /** Drafts and what is still to come. */
    case Open = 'open';
    case ToApprove = 'to_approve';

    /** Should have been here. */
    case Late = 'late';
    case Closed = 'closed';
    case All = 'all';
}
