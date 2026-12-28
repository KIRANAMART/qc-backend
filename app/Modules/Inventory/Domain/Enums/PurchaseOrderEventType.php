<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

/** A line of "What happened" on the page of a purchase order. */
enum PurchaseOrderEventType: string
{
    case Created = 'created';
    case Edited = 'edited';
    case ApprovalAsked = 'approval_asked';

    /** The approver wants something changed. */
    case SentBack = 'sent_back';
    case Sent = 'sent';

    /** A goods receipt was finished. */
    case Received = 'received';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
}
