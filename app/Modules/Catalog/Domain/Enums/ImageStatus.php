<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

enum ImageStatus: string
{
    /** The shop sizes are being made. */
    case Processing = 'processing';
    case Ready = 'ready';
    /** The file could not be opened, or making the sizes failed for good. */
    case Failed = 'failed';
}
