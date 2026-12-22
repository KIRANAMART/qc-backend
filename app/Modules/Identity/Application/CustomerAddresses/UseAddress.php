<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAddresses;

use App\Modules\Identity\Domain\Models\CustomerAddress;

/**
 * POST /customer/v1/addresses/{id}/use: chosen in the location picker or at checkout. The last used
 * address is the location on a new device, and becomes the default when the default is deleted.
 */
final class UseAddress
{
    public function __construct(private readonly CheckAddressDelivery $check) {}

    public function __invoke(CustomerAddress $address): AddressDelivery
    {
        $address->forceFill(['last_used_at' => now()])->save();

        return ($this->check)($address);
    }
}
