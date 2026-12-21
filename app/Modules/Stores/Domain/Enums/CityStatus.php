<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Enums;

/** Live = customers in the city can order. Coming soon = they see the "coming soon" page (STR-W1). */
enum CityStatus: string
{
    case ComingSoon = 'coming_soon';
    case Live = 'live';
}
