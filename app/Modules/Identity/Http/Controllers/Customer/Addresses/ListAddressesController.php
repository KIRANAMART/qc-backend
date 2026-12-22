<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Addresses;

use App\Modules\Identity\Application\CustomerAddresses\AddressBook;
use App\Modules\Identity\Application\CustomerAddresses\ListAddresses;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Http\Resources\CustomerAddressResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Addresses
 */
final class ListAddressesController
{
    /**
     * List your saved addresses.
     *
     * The default first, then the last used. No pages: meta.limit (10) is the most an account can keep.
     * "delivery" is checked now for every address, not read from an old result.
     */
    public function __invoke(Request $request, ListAddresses $list): AnonymousResourceCollection
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        return CustomerAddressResource::collection($list($customer))
            ->additional(['meta' => ['limit' => AddressBook::MAX_ADDRESSES]]);
    }
}
