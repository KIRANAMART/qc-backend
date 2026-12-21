<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain;

/** A point on the map (WGS 84), rounded to 6 decimals (about 10 cm). */
final readonly class GeoPoint
{
    private const EARTH_RADIUS_KM = 6371.0088;

    public float $latitude;

    public float $longitude;

    public function __construct(float $latitude, float $longitude)
    {
        $this->latitude = round($latitude, 6);
        $this->longitude = round($longitude, 6);
    }

    /** Straight-line distance (haversine). Good for limits; use PostGIS for searches. */
    public function kilometresTo(self $other): float
    {
        $dLat = deg2rad($other->latitude - $this->latitude);
        $dLng = deg2rad($other->longitude - $this->longitude);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($this->latitude)) * cos(deg2rad($other->latitude)) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(min(1.0, sqrt($a)));
    }

    public function equals(self $other): bool
    {
        return $this->latitude === $other->latitude && $this->longitude === $other->longitude;
    }
}
