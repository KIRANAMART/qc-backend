<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** The sizes customers get, all square WebP. */
enum ImageSize: string
{
    /** Cart and lists. */
    case Thumb = 'thumb';
    /** Product tiles. */
    case Card = 'card';
    /** Product page. */
    case Full = 'full';

    /** Longest side in pixels. A smaller original stays smaller. */
    public function pixels(): int
    {
        return match ($this) {
            self::Thumb => 160,
            self::Card => 480,
            self::Full => 1200,
        };
    }
}
