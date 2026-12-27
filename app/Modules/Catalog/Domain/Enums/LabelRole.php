<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Whose name and address the label shows. */
enum LabelRole: string
{
    case Manufacturer = 'manufacturer';
    case Packer = 'packer';
    case Importer = 'importer';
}
