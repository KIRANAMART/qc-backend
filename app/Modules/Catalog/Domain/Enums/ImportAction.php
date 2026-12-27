<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

enum ImportAction: string
{
    case Create = 'create';
    case Change = 'change';
}
