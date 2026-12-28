<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum ReceiptStatus: string
{
    case Counting = 'counting';
    case Finished = 'finished';
    case ThrownAway = 'thrown_away';
}
