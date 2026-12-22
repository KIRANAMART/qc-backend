<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Serviceability;

/**
 * Do we deliver to this place, from which store and which vendor locations (KAN-317), and right now? The one
 * check for the location picker, the address book, cart and checkout (KAN-261). Ask again at checkout: hours and areas change.
 */
interface ChecksServiceability
{
    public function at(float $latitude, float $longitude): Serviceability;
}
