<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enums;

enum StaffStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
