<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Addresses;

use App\Modules\Identity\Application\CustomerAddresses\UseAddress;
use App\Modules\Identity\Domain\Models\CustomerAddress;
use App\Modules\Identity\Http\Resources\CustomerAddressResource;

/**
 * @tags Addresses
 */
final class UseAddressController
{
    /**
     * Remember that an address was chosen.
     *
     * Call it when the customer picks a saved address in the location picker or at checkout. The last used
     * address is the location on a new device. 404 for an address of someone else.
     */
    public function __invoke(CustomerAddress $address, UseAddress $use): CustomerAddressResource
    {
        return new CustomerAddressResource($use($address));
    }
}
