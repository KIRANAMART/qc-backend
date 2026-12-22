<?php

declare(strict_types=1);

use App\Modules\Stores\Domain\Casts\PostgisPolygon;
use App\Modules\Stores\Domain\GeoPoint;
use App\Modules\Stores\Domain\ServiceAreaShape;

it('makes a circle whose corners are all at the radius', function (): void {
    $centre = new GeoPoint(12.9719, 77.6412);
    $circle = ServiceAreaShape::circle($centre, 3.2);

    expect($circle->points)->toHaveCount(64);
    foreach ($circle->points as $point) {
        expect($centre->kilometresTo($point))->toEqualWithDelta(3.2, 0.001);
    }
    // North first, then clockwise.
    expect($circle->points[0]->latitude)->toBeGreaterThan(12.99)
        ->and($circle->points[16]->longitude)->toBeGreaterThan(77.66);
});

it('drops a repeated first point at the end of a drawing', function (): void {
    $points = [new GeoPoint(12, 77), new GeoPoint(12, 78), new GeoPoint(13, 78)];

    expect(ServiceAreaShape::drawn([...$points, new GeoPoint(12, 77)])->points)->toEqual($points)
        ->and(ServiceAreaShape::drawn($points)->points)->toEqual($points);
});

it('writes and reads the polygon format of PostGIS', function (): void {
    $points = [new GeoPoint(12.5, 77.25), new GeoPoint(12.5, 78), new GeoPoint(13, 78)];

    expect(PostgisPolygon::decode(PostgisPolygon::encode($points)))->toEqual($points)
        ->and(fn () => PostgisPolygon::decode('0101000020E6100000'))->toThrow(InvalidArgumentException::class);
});
