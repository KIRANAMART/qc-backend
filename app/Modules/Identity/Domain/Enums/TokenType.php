<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enums;

enum TokenType: string
{
    case Access = 'access';
    case Refresh = 'refresh';

    /** Readable prefix so secret scanners and people can tell the tokens apart. */
    public function prefix(): string
    {
        return match ($this) {
            self::Access => 'qcsa_',
            self::Refresh => 'qcsr_',
        };
    }
}
