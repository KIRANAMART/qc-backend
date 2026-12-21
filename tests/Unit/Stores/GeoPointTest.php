<?php

declare(strict_types=1);

use App\Modules\Stores\Domain\Casts\PostgisPoint;
use App\Modules\Stores\Domain\GeoPoint;
use App\Modules\Stores\Domain\Models\DarkStore;

it('rounds to 6 decimals and measures distance in kilometres', function (): void {
    $bengaluru = new GeoPoint(12.97160049, 77.5946);
    $mysuru = new GeoPoint(12.2958, 76.6394);

    expect($bengaluru->latitude)->toBe(12.9716)
        ->and($bengaluru->kilometresTo($mysuru))->toEqualWithDelta(128, 1)
        ->and($bengaluru->kilometresTo($bengaluru))->toBe(0.0)
        ->and($bengaluru->equals(new GeoPoint(12.9716, 77.5946)))->toBeTrue()
        ->and($bengaluru->equals($mysuru))->toBeFalse();
});

it('refuses a column value that is not a WGS 84 point and a value that is not a GeoPoint', function (Closure $use): void {
    expect(fn () => $use(new PostgisPoint, new DarkStore))->toThrow(InvalidArgumentException::class);
})->with([
    'other SRID' => [fn (PostgisPoint $cast, DarkStore $store) => $cast->get($store, 'location', '0101000020E7100000'.str_repeat('0', 32), [])],
    'text' => [fn (PostgisPoint $cast, DarkStore $store) => $cast->get($store, 'location', 'POINT(1 2)', [])],
    'array' => [fn (PostgisPoint $cast, DarkStore $store) => $cast->set($store, 'location', [12.9, 77.5], [])],
]);
