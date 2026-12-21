<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Enums;

/** Who runs the dark store: we do, or a franchise partner. */
enum StoreType: string
{
    case Company = 'company';
    case Franchise = 'franchise';
}
