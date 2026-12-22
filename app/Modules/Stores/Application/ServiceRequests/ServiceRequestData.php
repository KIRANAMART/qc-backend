<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\ServiceRequests;

use App\Support\Geo\GeoPoint;

/** The "Notify me" form, validated. */
final readonly class ServiceRequestData
{
    public function __construct(
        public string $phone,
        public GeoPoint $location,
        public string $area,
        public ?string $city,
        public string $pincode,
        public string $consentText,
    ) {}
}
