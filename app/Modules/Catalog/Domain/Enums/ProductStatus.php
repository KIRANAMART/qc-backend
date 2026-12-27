<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Draft = being prepared, may be incomplete. It becomes Active once; after that only Active and Hidden. */
enum ProductStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Hidden = 'hidden';
}
