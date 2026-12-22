<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Addresses;

use App\Modules\Identity\Application\CustomerAddresses\CreateAddress;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Http\Requests\Customer\Addresses\SaveAddressRequest;
use App\Modules\Identity\Http\Resources\CustomerAddressResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Addresses
 */
final class CreateAddressController
{
    /**
     * Save an address.
     *
     * The first one becomes the default. A place we do not deliver to can be saved, "delivery" says so.
     * 409 ADDRESS_LIMIT_REACHED when 10 are saved.
     *
     * @status 201
     */
    public function __invoke(SaveAddressRequest $request, CreateAddress $create): JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        return (new CustomerAddressResource($create($customer, $request->addressData())))->response()->setStatusCode(201);
    }
}
