<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain;

use App\Modules\Stores\Domain\Enums\ServiceAreaMode;
use App\Support\Geo\GeoPoint;

/**
 * A service area as staff save it: a circle around the store, or a drawn shape. Both become one closed
 * line of points, so customers and other stores are checked against the same thing.
 */
final readonly class ServiceAreaShape
{
    /** Enough corners that a 10 km circle is at most 12 m off. */
    private const CIRCLE_POINTS = 64;

    /** @param  list<GeoPoint>  $points corners in order; the last one is joined to the first */
    private function __construct(
        public ServiceAreaMode $mode,
        public ?float $radiusKm,
        public array $points,
    ) {}

    public static function circle(GeoPoint $centre, float $radiusKm): self
    {
        $points = [];
        for ($i = 0; $i < self::CIRCLE_POINTS; $i++) {
            $points[] = $centre->towards(360 / self::CIRCLE_POINTS * $i, $radiusKm);
        }

        return new self(ServiceAreaMode::Radius, $radiusKm, $points);
    }

    /** @param  list<GeoPoint>  $points a repeated first point at the end is dropped */
    public static function drawn(array $points): self
    {
        if (count($points) > 1 && $points[0]->equals($points[count($points) - 1])) {
            array_pop($points);
        }

        return new self(ServiceAreaMode::Shape, null, $points);
    }
}
