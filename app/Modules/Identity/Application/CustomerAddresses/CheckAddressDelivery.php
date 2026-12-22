<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAddresses;

use App\Modules\Identity\Domain\Models\CustomerAddress;
use App\Modules\Stores\Contracts\Serviceability\ChecksServiceability;

/** Checks an address against the service areas and hours of now, never from the saved result. */
final class CheckAddressDelivery
{
    public function __construct(private readonly ChecksServiceability $serviceability) {}

    public function __invoke(CustomerAddress $address): AddressDelivery
    {
        return new AddressDelivery($address, $this->serviceability->at($address->location->latitude, $address->location->longitude));
    }

    /** The same check, and puts its result on the (not yet saved) address. */
    public function record(CustomerAddress $address): AddressDelivery
    {
        $checked = $this($address);

        $address->forceFill([
            'city_id' => $checked->delivery->city?->id,
            'store_id' => $checked->delivery->store?->id,
            'not_serviceable_reason' => $checked->delivery->reason?->value,
            'serviceability_checked_at' => now(),
        ]);

        return $checked;
    }
}
