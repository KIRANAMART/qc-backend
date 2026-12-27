<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

enum RequestPhotoKind: string
{
    case Front = 'front';
    /** With the label. */
    case Back = 'back';
    case Other = 'other';
}
