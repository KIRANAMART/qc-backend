<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Product = one answer for all sizes. Pack size = each size can differ, like flavour. */
enum AttributeOwner: string
{
    case Product = 'product';
    case PackSize = 'pack_size';
}
