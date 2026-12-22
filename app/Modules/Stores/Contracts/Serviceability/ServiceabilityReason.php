<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Serviceability;

/**
 * Why a customer can't order from our own stores to a place now. Vendors may still deliver there.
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
