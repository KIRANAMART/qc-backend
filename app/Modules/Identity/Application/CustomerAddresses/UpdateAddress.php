<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAddresses;

use App\Modules\Identity\Domain\Models\CustomerAddress;

/** PATCH /customer/v1/addresses/{id} */
final class UpdateAddress
{
    public function __construct(
        private readonly AddressBook $book,
        private readonly CheckAddressDelivery $check,
    ) {}

    public function __invoke(CustomerAddress $address, AddressData $data): AddressDelivery
    {
        return $this->book->change($address->customer_id, function () use ($address, $data): AddressDelivery {
            // Read again: another device may have deleted it or changed the default meanwhile.
            $address->refresh()->fill($data->attributes());
            $checked = $this->check->record($address);
            $address->save();

            if ($data->makeDefault) {
                $this->book->setDefault($address);
            }

            return $checked;
        });
    }
}
