<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Hidden records stay for staff; customers and the product form no longer see them (CAT-W1). */
enum CatalogStatus: string
{
    case Active = 'active';
    case Hidden = 'hidden';
}
