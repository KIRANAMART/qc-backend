<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAddresses;

use App\Modules\Identity\Domain\Models\CustomerAddress;

/** POST /customer/v1/addresses/{id}/make-default */
final class MakeAddressDefault
{
    public function __construct(
        private readonly AddressBook $book,
        private readonly CheckAddressDelivery $check,
    ) {}

    public function __invoke(CustomerAddress $address): AddressDelivery
    {
        $this->book->change($address->customer_id, fn () => $this->book->setDefault($address->refresh()));

        return ($this->check)($address);
    }
}
