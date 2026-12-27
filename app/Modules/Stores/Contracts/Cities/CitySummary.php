<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Cities;

use App\Support\Geo\GeoPoint;

/** What other modules may know about a city. */
final readonly class CitySummary
{
    /** How far a shop may be from the centre of its city. */
    public const MAX_KM_FROM_CENTRE = 50;

    public function __construct(
        public string $id,
        public string $name,
        public string $state,
        /** First two digits of every GSTIN of that state, e.g. 29 for Karnataka. */
        public string $gstStateCode,
        public GeoPoint $centre,
        /** BLR, the first part of its store codes. */
        public string $code,
        /** False = coming soon: nobody can order there yet. */
        public bool $live,
    ) {}

    public function reaches(GeoPoint $point): bool
    {
        return $point->kilometresTo($this->centre) <= self::MAX_KM_FROM_CENTRE;
    }
}
