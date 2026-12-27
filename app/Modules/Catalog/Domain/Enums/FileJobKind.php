<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

enum FileJobKind: string
{
    case Import = 'import';
    case Export = 'export';

    public function prefix(): string
    {
        return $this === self::Import ? 'IM' : 'EX';
    }
}
