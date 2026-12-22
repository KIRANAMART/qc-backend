<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAddresses;

use App\Modules\Identity\Domain\Models\CustomerAddress;

/** DELETE /customer/v1/addresses/{id}. The row is really gone: it is personal data and orders have their own copy. */
final class DeleteAddress
{
    public function __construct(private readonly AddressBook $book) {}

    public function __invoke(CustomerAddress $address): void
    {
        $this->book->change($address->customer_id, function () use ($address): void {
            $address->refresh()->delete();

            if ($address->is_default) {
                $next = CustomerAddress::query()->ownedBy($address->customer_id)->inBookOrder()->first();

                if ($next !== null) {
                    $this->book->setDefault($next);
                }
            }
        });
    }
}
