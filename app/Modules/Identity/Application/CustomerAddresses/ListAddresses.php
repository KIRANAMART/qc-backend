<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAddresses;

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Domain\Models\CustomerAddress;
use Illuminate\Support\Collection;

/** GET /customer/v1/addresses */
final class ListAddresses
{
    public function __construct(private readonly CheckAddressDelivery $check) {}

    /** @return Collection<int, AddressDelivery> at most 10, so there are no pages */
    public function __invoke(Customer $customer): Collection
    {
        return CustomerAddress::query()->ownedBy($customer->id)->inBookOrder()->get()->toBase()
            ->map(fn (CustomerAddress $address): AddressDelivery => ($this->check)($address));
    }
}
