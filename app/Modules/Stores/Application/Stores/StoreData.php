<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Stores\Domain\Enums\StoreType;
use App\Modules\Stores\Domain\GeoPoint;

/** The checked fields of the shared create / edit form (STR-W2). The city is only chosen on create. */
final readonly class StoreData
{
    public function __construct(
        public string $name,
        public StoreType $type,
        public ?string $franchisePartner,
        public string $buildingStreet,
        public string $area,
        public string $pincode,
        public ?string $landmark,
        public GeoPoint $location,
        public string $contactName,
        public string $contactPhone,
        public ?string $contactEmail,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type,
            'franchise_partner' => $this->franchisePartner,
            'building_street' => $this->buildingStreet,
            'area' => $this->area,
            'pincode' => $this->pincode,
            'landmark' => $this->landmark,
            'location' => $this->location,
            'contact_name' => $this->contactName,
            'contact_phone' => $this->contactPhone,
            'contact_email' => $this->contactEmail,
        ];
    }
}
