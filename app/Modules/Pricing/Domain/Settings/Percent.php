<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Settings;

final class Percent
{
    /** 1450 => "14.5%" */
    public static function text(int $bps): string
    {
        return ($bps / 100).'%';
    }
}
