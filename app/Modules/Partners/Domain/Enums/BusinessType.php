<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

enum BusinessType: string
{
    case Proprietorship = 'proprietorship';
    case Partnership = 'partnership';
    case Llp = 'llp';
    case PrivateLimited = 'private_limited';
    case Other = 'other';
}
