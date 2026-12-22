<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Models;

use App\Modules\Stores\Domain\Casts\PostgisPoint;
use App\Modules\Stores\Domain\Casts\PostgisPolygon;
use App\Modules\Stores\Domain\Enums\ServiceAreaMode;
use App\Modules\Stores\Domain\GeoPoint;
use App\Modules\Stores\Domain\ServiceAreaShape;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Where a store delivers. Areas of two stores never overlap, so an address belongs to one store only.
 *
 * @property string $store_id
 * @property ServiceAreaMode $mode
 * @property float|null $radius_km only for mode radius
 * @property list<GeoPoint> $boundary corners in order, also for a circle
 * @property GeoPoint $centre store pin when the area was saved
 * @property string|null $updated_by_id
 * @property string|null $updated_by_name
 * @property int $version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read DarkStore $store
 */
final class ServiceArea extends Model
{
    protected $table = 'stores.service_areas';

    protected $primaryKey = 'store_id';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'mode' => ServiceAreaMode::class,
            'radius_km' => 'float',
            'boundary' => PostgisPolygon::class,
            'centre' => PostgisPoint::class,
            'version' => 'integer',
        ];
    }

    public function use(ServiceAreaShape $shape, GeoPoint $centre): self
    {
        return $this->fill([
            'mode' => $shape->mode,
            'radius_km' => $shape->radiusKm,
            'boundary' => $shape->points,
            'centre' => $centre,
        ]);
    }

    /** @return BelongsTo<DarkStore, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(DarkStore::class, 'store_id');
    }
}
