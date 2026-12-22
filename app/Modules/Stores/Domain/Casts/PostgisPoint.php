<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Casts;

use App\Modules\Stores\Domain\GeoPoint;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * geography(Point, 4326) column <-> GeoPoint. PostGIS returns a point as EWKB hex and accepts the same
 * text, so no extra query or ST_ function is needed: byte order, type + SRID flag, SRID, x (longitude),
 * y (latitude). Writing the very format PostGIS returns also keeps Eloquent's isDirty() right.
 *
 * @implements CastsAttributes<GeoPoint, mixed>
 */
final class PostgisPoint implements CastsAttributes
{
    /** Little endian, Point with SRID, 4326. */
    private const HEADER = '0101000020E6100000';

    /** @param  array<string, mixed>  $attributes */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?GeoPoint
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value) || strlen($value) !== 50 || ! str_starts_with($value, self::HEADER)) {
            throw new InvalidArgumentException("Column [{$key}] is not a geography(Point, 4326) value.");
        }

        /** @var array{x: float, y: float} $point */
        $point = unpack('ex/ey', (string) hex2bin(substr($value, 18)));

        return new GeoPoint(latitude: $point['y'], longitude: $point['x']);
    }

    /** @param  array<string, mixed>  $attributes */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! $value instanceof GeoPoint) {
            throw new InvalidArgumentException("Set [{$key}] to a GeoPoint.");
        }

        return self::encode($value);
    }

    /** Also usable as a query binding: "?::geography" or "?::geometry". */
    public static function encode(GeoPoint $point): string
    {
        return self::HEADER.strtoupper(bin2hex(pack('ee', $point->longitude, $point->latitude)));
    }
}
