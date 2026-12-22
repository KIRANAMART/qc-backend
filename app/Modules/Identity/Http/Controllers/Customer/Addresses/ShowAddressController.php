<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Addresses;

use App\Modules\Identity\Application\CustomerAddresses\CheckAddressDelivery;
use App\Modules\Identity\Domain\Models\CustomerAddress;
use App\Modules\Identity\Http\Resources\CustomerAddressResource;

/**
 * @tags Addresses
 */
final class ShowAddressController
{
    /**
     * Show one of your addresses.
     *
     * 404 for an address of someone else.
     */
    public function __invoke(CustomerAddress $address, CheckAddressDelivery $check): CustomerAddressResource
    {
        return new CustomerAddressResource($check($address));
    }
}
