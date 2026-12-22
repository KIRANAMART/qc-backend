<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Addresses;

use App\Modules\Identity\Application\CustomerAddresses\DeleteAddress;
use App\Modules\Identity\Domain\Models\CustomerAddress;
use Illuminate\Http\Response;

/**
 * @tags Addresses
 */
final class DeleteAddressController
{
    /**
     * Delete an address.
     *
     * When it was the default, the last used of the others becomes the default. Orders keep their copy.
     * 404 for an address of someone else.
     */
    public function __invoke(CustomerAddress $address, DeleteAddress $delete): Response
    {
        $delete($address);

        return response()->noContent();
    }
}
