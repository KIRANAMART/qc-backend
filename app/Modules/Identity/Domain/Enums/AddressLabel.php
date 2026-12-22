<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enums;

/** "Save as" of a customer address. Other has its own name. */
enum AddressLabel: string
{
    case Home = 'home';
    case Work = 'work';
    case Other = 'other';
}
