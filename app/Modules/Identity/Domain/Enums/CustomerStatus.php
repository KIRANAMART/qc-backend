<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enums;

enum CustomerStatus: string
{
    case Active = 'active';
    // Blocked by support (fraud, abuse): no sign-in of any kind.
    case Blocked = 'blocked';
}
