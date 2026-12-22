<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAddresses;

use App\Modules\Identity\Domain\Enums\AddressLabel;
use App\Support\Geo\GeoPoint;

/** The address form, validated. */
final readonly class AddressData
{
    public function __construct(
        public AddressLabel $label,
        public ?string $customLabel,
        public string $house,
        public string $buildingStreet,
        public ?string $landmark,
        public string $area,
        public ?string $city,
        public string $pincode,
        public GeoPoint $location,
        public string $receiverName,
        public string $receiverPhone,
        public bool $makeDefault,
    ) {}

    /** @return array<string, mixed> */
    public function attributes(): array
    {
        return [
            'label' => $this->label,
            'custom_label' => $this->customLabel,
            'house' => $this->house,
            'building_street' => $this->buildingStreet,
            'landmark' => $this->landmark,
            'area' => $this->area,
            'city' => $this->city,
            'pincode' => $this->pincode,
            'location' => $this->location,
            'receiver_name' => $this->receiverName,
            'receiver_phone' => $this->receiverPhone,
        ];
    }
}
