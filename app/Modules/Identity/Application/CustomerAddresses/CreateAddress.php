<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAddresses;

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Domain\Models\CustomerAddress;

/** POST /customer/v1/addresses. A place we do not deliver to can be saved too. */
final class CreateAddress
{
    public function __construct(
        private readonly AddressBook $book,
        private readonly CheckAddressDelivery $check,
    ) {}

    public function __invoke(Customer $customer, AddressData $data): AddressDelivery
    {
        return $this->book->change($customer->id, function () use ($customer, $data): AddressDelivery {
            $saved = CustomerAddress::query()->ownedBy($customer->id)->count();

            if ($saved >= AddressBook::MAX_ADDRESSES) {
                throw AddressException::limitReached(AddressBook::MAX_ADDRESSES);
            }

            $address = new CustomerAddress($data->attributes());
            $address->forceFill(['customer_id' => $customer->id]);
            $checked = $this->check->record($address);
            $address->save();

            if ($saved === 0 || $data->makeDefault) {
                $this->book->setDefault($address);
            }

            return $checked;
        });
    }
}
