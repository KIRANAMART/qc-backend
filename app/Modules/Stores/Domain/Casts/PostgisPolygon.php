<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Casts;

use App\Modules\Stores\Domain\GeoPoint;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * geometry(Polygon, 4326) column with one ring <-> list of corner points (the closing point is only in the
 * database). Uses EWKB hex like PostgisPoint: header, number of rings, number of points, then x and y of each.
 *
 * @implements CastsAttributes<list<GeoPoint>, mixed>
 */
final class PostgisPolygon implements CastsAttributes
{
    /** Little endian, Polygon with SRID, 4326, one ring. */
    private const HEADER = '0103000020E610000001000000';

    /**
     * @param  array<string, mixed>  $attributes
     * @return list<GeoPoint>|null
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        return $value === null ? null : self::decode($value);
    }

    /** @param  array<string, mixed>  $attributes */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_array($value)) {
            throw new InvalidArgumentException("Set [{$key}] to a list of GeoPoints.");
        }

        return self::encode(array_values($value));
    }

    /** @param  list<GeoPoint>  $points */
    public static function encode(array $points): string
    {
        $ring = [...$points, $points[0] ?? throw new InvalidArgumentException('A polygon needs points.')];
        $bytes = pack('V', count($ring));
        foreach ($ring as $point) {
            $bytes .= pack('ee', $point->longitude, $point->latitude);
        }

        return self::HEADER.strtoupper(bin2hex($bytes));
    }

    /** @return list<GeoPoint> */
    public static function decode(mixed $value): array
    {
        if (! is_string($value) || ! str_starts_with($value, self::HEADER)) {
            throw new InvalidArgumentException('Not a geometry(Polygon, 4326) value with one ring.');
        }

        /** @var array<int, float> $numbers x, y, x, y, ... (from index 1) */
        $numbers = unpack('e*', (string) hex2bin(substr($value, strlen(self::HEADER) + 8)));

        $points = [];
        foreach (array_chunk($numbers, 2) as [$longitude, $latitude]) {
            $points[] = new GeoPoint($latitude, $longitude);
        }
        array_pop($points);

        return $points;
    }
}
