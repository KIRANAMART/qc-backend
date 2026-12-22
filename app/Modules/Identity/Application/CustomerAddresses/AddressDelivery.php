<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAddresses;

use App\Modules\Identity\Domain\Models\CustomerAddress;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;

/** An address with the answer of the delivery check of this moment. */
final readonly class AddressDelivery
{
    public function __construct(
        public CustomerAddress $address,
        public Serviceability $delivery,
    ) {}
}
