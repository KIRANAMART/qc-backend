<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Stores\Domain\Casts\PostgisPoint;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Enums\StoreType;
use App\Modules\Stores\Domain\GeoPoint;
use Database\Factories\DarkStoreFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A dark store: where orders of its service area are packed. Never deleted in Release 1.
 *
 * @property string $id
 * @property string $city_id
 * @property int $number running number in the city
 * @property string $code city code + number (BLR-07), never changes
 * @property string $name
 * @property StoreType $type
 * @property string|null $franchise_partner only for type franchise
 * @property string $building_street
 * @property string $area
 * @property string $pincode
 * @property string|null $landmark
 * @property GeoPoint $location rider pickup door
 * @property string $contact_name
 * @property string $contact_phone +91XXXXXXXXXX
 * @property string|null $contact_email
 * @property StoreStatus $status
 * @property string|null $created_by_id
 * @property string|null $created_by_name
 * @property int $version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read City $city
 * @property-read StoreStatusChange|null $latestStatusChange
 * @property-read ServiceArea|null $serviceArea
 * @property-read StoreTimings|null $timings
 */
#[UseFactory(DarkStoreFactory::class)]
final class DarkStore extends Model implements BelongsToCityOrStore
{
    /** @use HasFactory<DarkStoreFactory> */
    use HasFactory, HasUlids;

    protected $table = 'stores.dark_stores';

    /** The fields of the form. City, code and status are set by their own actions. */
    protected $fillable = ['name', 'type', 'franchise_partner', 'building_street', 'area', 'pincode', 'landmark',
        'location', 'contact_name', 'contact_phone', 'contact_email'];

    /** Same defaults as the table, so a new model has them before it is reloaded. */
    protected $attributes = ['status' => 'setup', 'version' => 1];

    protected function casts(): array
    {
        return [
            'type' => StoreType::class,
            'status' => StoreStatus::class,
            'location' => PostgisPoint::class,
            'number' => 'integer',
            'version' => 'integer',
        ];
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** @return HasMany<StoreStatusChange, $this> */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(StoreStatusChange::class, 'store_id')->orderByDesc('id');
    }

    /** @return HasOne<StoreStatusChange, $this> */
    public function latestStatusChange(): HasOne
    {
        return $this->hasOne(StoreStatusChange::class, 'store_id')->latestOfMany('id');
    }

    /** @return HasOne<ServiceArea, $this> */
    public function serviceArea(): HasOne
    {
        return $this->hasOne(ServiceArea::class, 'store_id');
    }

    /** @return HasOne<StoreTimings, $this> */
    public function timings(): HasOne
    {
        return $this->hasOne(StoreTimings::class, 'store_id');
    }

    /** @return HasMany<StoreClosure, $this> */
    public function closures(): HasMany
    {
        return $this->hasMany(StoreClosure::class, 'store_id')->orderBy('starts_on');
    }

    public function staffScopeCityId(): string
    {
        return $this->city_id;
    }

    public function staffScopeStoreId(): string
    {
        return $this->id;
    }
}
