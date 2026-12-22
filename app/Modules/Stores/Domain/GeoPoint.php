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

    /** The point this many kilometres away in a compass direction (0 = north, 90 = east). */
    public function towards(float $degrees, float $kilometres): self
    {
        $angle = $kilometres / self::EARTH_RADIUS_KM;
        $lat = deg2rad($this->latitude);
        $bearing = deg2rad($degrees);

        $toLat = asin(sin($lat) * cos($angle) + cos($lat) * sin($angle) * cos($bearing));
        $toLng = deg2rad($this->longitude) + atan2(
            sin($bearing) * sin($angle) * cos($lat),
            cos($angle) - sin($lat) * sin($toLat),
        );

        return new self(rad2deg($toLat), rad2deg($toLng));
    }

    public function equals(self $other): bool
    {
        return $this->latitude === $other->latitude && $this->longitude === $other->longitude;
    }
}
