<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Support\Geo\GeoPoint;
use App\Support\OpeningHours\ClosedDays;
use App\Support\OpeningHours\WeeklyHours;

/** The checked fields of the location form, saved together. */
final readonly class LocationData
{
    /** @param  list<ClosedDays>  $closures  all running and planned ones */
    public function __construct(
        public string $name,
        public string $buildingStreet,
        public string $area,
        public string $pincode,
        public ?string $landmark,
        public GeoPoint $location,
        public string $contactName,
        public string $contactPhone,
        /** Null together with the delivery time: not set yet. */
        public ?float $radiusKm,
        public ?int $deliveryMinutes,
        public ?WeeklyHours $hours,
        public array $closures,
    ) {}

    /** @return array<string, mixed> */
    public function address(): array
    {
        return [
            'name' => $this->name,
            'building_street' => $this->buildingStreet,
            'area' => $this->area,
            'pincode' => $this->pincode,
            'landmark' => $this->landmark,
            'location' => $this->location,
            'contact_name' => $this->contactName,
            'contact_phone' => $this->contactPhone,
        ];
    }

    /** @return array<string, mixed> */
    public function delivery(): array
    {
        return ['radius_km' => $this->radiusKm, 'delivery_minutes' => $this->deliveryMinutes, 'opening_hours' => $this->hours];
    }

    public function hasDelivery(): bool
    {
        return $this->radiusKm !== null || $this->deliveryMinutes !== null || $this->hours !== null || $this->closures !== [];
    }
}
