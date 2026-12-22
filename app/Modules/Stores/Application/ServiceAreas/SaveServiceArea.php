<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\ServiceAreas;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Stores\Application\Stores\StoreAudit;
use App\Modules\Stores\Domain\Enums\ServiceAreaMode;
use App\Modules\Stores\Domain\GeoPoint;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\ServiceArea;
use App\Modules\Stores\Domain\ServiceAreaShape;
use Illuminate\Support\Facades\DB;

/**
 * PUT /admin/v1/stores/{id}/service-area: the first area or a new one. It counts for new orders at once.
 */
final class SaveServiceArea
{
    /** Any fixed number: everyone who saves an area waits for the same lock. */
    private const LOCK = 261_001;

    public function __construct(
        private readonly ServiceAreaRules $rules,
        private readonly StoreAudit $audit,
        private readonly CurrentStaffMember $staff,
    ) {}

    /**
     * @param  float|null  $radiusKm  a circle around the store; null = the drawn points
     * @param  list<GeoPoint>  $points
     * @param  int|null  $version  the version the editor loaded, null when there was no area yet
     */
    public function __invoke(DarkStore $store, ?float $radiusKm, array $points, ?int $version): void
    {
        DB::transaction(function () use ($store, $radiusKm, $points, $version): void {
            // One save at a time, else two new areas could overlap without seeing each other.
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);
            // The pin can't move while it is checked against the area.
            $store = DarkStore::query()->lockForUpdate()->findOrFail($store->id);
            $area = $store->serviceArea ?? new ServiceArea(['store_id' => $store->id]);

            if (($area->exists ? $area->version : null) !== $version) {
                throw ServiceAreaException::changedByOthers();
            }

            $shape = $radiusKm === null ? ServiceAreaShape::drawn($points) : ServiceAreaShape::circle($store->location, $radiusKm);
            $this->rules->check($store, $shape);

            $before = $area->exists ? self::snapshot($area) : [];
            $area->use($shape, $store->location);

            if (self::snapshot($area) === $before) {
                return;
            }

            $area->version = ($version ?? 0) + 1;
            $area->updated_by_id = $this->staff->id();
            $area->updated_by_name = $this->staff->name();
            $area->save();

            $this->audit->change('store.service_area_saved', $store, $before, self::snapshot($area));
        });
    }

    /** @return array<string, mixed> the audited fields; the corners of a circle follow from centre and radius */
    private static function snapshot(ServiceArea $area): array
    {
        $text = fn (GeoPoint $point): string => "{$point->latitude}, {$point->longitude}";

        return [
            'service_area_mode' => $area->mode->value,
            'service_area_centre' => $text($area->centre),
            'service_area_radius_km' => $area->radius_km,
            'service_area_points' => $area->mode === ServiceAreaMode::Shape ? array_map($text, $area->boundary) : null,
        ];
    }
}
