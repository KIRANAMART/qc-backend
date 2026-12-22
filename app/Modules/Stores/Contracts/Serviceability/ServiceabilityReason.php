<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Serviceability;

/**
 * Why a customer can't order to a place now.
 *   outside      no store delivers there
 *   coming_soon  the city is announced but not live yet
 *   closed       a store delivers there, but takes no orders now (hours, holiday or switched off)
 */
enum ServiceabilityReason: string
{
    case Outside = 'outside';
    case ComingSoon = 'coming_soon';
    case Closed = 'closed';
}
