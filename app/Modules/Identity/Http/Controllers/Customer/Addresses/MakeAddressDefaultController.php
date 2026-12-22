<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Addresses;

use App\Modules\Identity\Application\CustomerAddresses\MakeAddressDefault;
use App\Modules\Identity\Domain\Models\CustomerAddress;
use App\Modules\Identity\Http\Resources\CustomerAddressResource;

/**
 * @tags Addresses
 */
final class MakeAddressDefaultController
{
    /**
     * Make an address the default.
     *
     * The old default loses the flag, there is always exactly one. 404 for an address of someone else.
     */
    public function __invoke(CustomerAddress $address, MakeAddressDefault $makeDefault): CustomerAddressResource
    {
        return new CustomerAddressResource($makeDefault($address));
    }
}
