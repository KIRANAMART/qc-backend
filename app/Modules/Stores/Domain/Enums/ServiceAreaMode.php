<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Enums;

/** Radius = a circle around the store pin. Shape = drawn by hand on the map (STR-W3). */
enum ServiceAreaMode: string
{
    case Radius = 'radius';
    case Shape = 'shape';
}
