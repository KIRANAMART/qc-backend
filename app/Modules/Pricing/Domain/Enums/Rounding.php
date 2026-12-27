<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

enum Rounding: string
{
    /** To the paisa. */
    case None = 'none';

    /** Nearest rupee, 50 paise go up. */
    case Nearest = 'nearest';
    case Down = 'down';
    case Up = 'up';

    /** Nearest price that ends in 9 rupees, from 20 rupees. Below that like nearest. */
    case Nine = 'nine';

    public function apply(int $paise): int
    {
        return match (true) {
            $this === self::None => $paise,
            $this === self::Down => intdiv($paise, 100) * 100,
            $this === self::Up => intdiv($paise + 99, 100) * 100,
            $this === self::Nine && $paise >= 2000 => intdiv($paise - 900 + 500, 1000) * 1000 + 900,
            default => intdiv($paise + 50, 100) * 100,
        };
    }
}
