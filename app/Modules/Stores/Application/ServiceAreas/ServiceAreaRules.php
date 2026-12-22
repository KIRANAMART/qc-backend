<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\ServiceAreas;

use App\Modules\Stores\Domain\Casts\PostgisPoint;
use App\Modules\Stores\Domain\Casts\PostgisPolygon;
use App\Modules\Stores\Domain\Enums\ServiceAreaMode;
use App\Modules\Stores\Domain\GeoPoint;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\ServiceAreaShape;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What a service area must be (STR-W3): lines that do not cross, the store inside, no point more than
 * 10 km away, and no overlap with any other store. Call it while SaveServiceArea holds its lock.
 */
final class ServiceAreaRules
{
    public const MAX_KM = 10;

    /** Saved points are rounded to about 10 cm, so a point drawn at the limit may be a bit over. */
    private const ROUNDING_KM = 0.001;

    /**
     * Two areas that share a border differ by the rounding of their points. An overlap counts once it is
     * wider than twice this many degrees (about 1 metre).
     */
    private const BORDER_DEGREES = 0.000005;

    public function check(DarkStore $store, ServiceAreaShape $shape): void
    {
        if ($shape->mode === ServiceAreaMode::Shape) {
            $this->checkDrawing($store->location, $shape);
        }

        $overlaps = $this->overlaps($store, $shape);
        if ($overlaps !== []) {
            throw ServiceAreaException::overlaps($overlaps);
        }
    }

    private function checkDrawing(GeoPoint $pin, ServiceAreaShape $shape): void
    {
        $message = match (true) {
            count($shape->points) < 3 => 'Draw at least 3 points.',
            $this->crosses($shape) => 'The lines cross each other. Move the points so that no lines cross.',
            ! $this->contains($shape, $pin) => 'The store must be inside the area.',
            $this->tooFar($pin, $shape) => 'Every point must be within '.self::MAX_KM.' km of the store.',
            default => null,
        };

        if ($message !== null) {
            throw ValidationException::withMessages(['points' => $message]);
        }
    }

    private function crosses(ServiceAreaShape $shape): bool
    {
        return ! DB::scalar('select ST_IsValid(?::geometry)', [PostgisPolygon::encode($shape->points)]);
    }

    private function contains(ServiceAreaShape $shape, GeoPoint $pin): bool
    {
        return (bool) DB::scalar('select ST_Contains(?::geometry, ?::geometry)',
            [PostgisPolygon::encode($shape->points), PostgisPoint::encode($pin)]);
    }

    private function tooFar(GeoPoint $pin, ServiceAreaShape $shape): bool
    {
        return array_any($shape->points, fn (GeoPoint $point): bool => $pin->kilometresTo($point) > self::MAX_KM + self::ROUNDING_KM);
    }

    /** @return list<AreaOverlap> */
    private function overlaps(DarkStore $store, ServiceAreaShape $shape): array
    {
        $rows = DB::select(<<<'SQL'
            select s.id, s.code, s.name, ST_Area(o.common::geography) / 1000000 as km2
            from stores.service_areas a
            join stores.dark_stores s on s.id = a.store_id
            cross join lateral (
                select ST_CollectionExtract(ST_Intersection(a.boundary, ?::geometry), 3) as common
            ) o
            where a.store_id <> ? and ST_Intersects(a.boundary, ?::geometry)
              and not ST_IsEmpty(ST_Buffer(o.common, ?::float8))
            order by km2 desc
            SQL, [$polygon = PostgisPolygon::encode($shape->points), $store->id, $polygon, -self::BORDER_DEGREES]);

        // At least 0.01, so a thin overlap never reads as "0 km²".
        return array_map(fn (object $row): AreaOverlap => new AreaOverlap(
            $row->id, $row->code, $row->name, max(0.01, round((float) $row->km2, 2))), $rows);
    }
}
