<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

enum MrpRequestStatus: string
{
    case Waiting = 'waiting';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
