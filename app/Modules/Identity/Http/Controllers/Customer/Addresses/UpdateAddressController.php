<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Addresses;

use App\Modules\Identity\Application\CustomerAddresses\UpdateAddress;
use App\Modules\Identity\Domain\Models\CustomerAddress;
use App\Modules\Identity\Http\Requests\Customer\Addresses\SaveAddressRequest;
use App\Modules\Identity\Http\Resources\CustomerAddressResource;

/**
 * @tags Addresses
 */
final class UpdateAddressController
{
    /**
     * Change an address.
     *
     * Send every field of the form. A moved pin is checked again. Orders already placed keep the old
     * address. 404 for an address of someone else.
     */
    public function __invoke(SaveAddressRequest $request, CustomerAddress $address, UpdateAddress $update): CustomerAddressResource
    {
        return new CustomerAddressResource($update($address, $request->addressData()));
    }
}
