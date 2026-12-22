<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Models;

use App\Modules\Partners\Domain\Enums\VendorLocationStatus;
use App\Support\Geo\GeoPoint;
use App\Support\Geo\PostgisPoint;
use App\Support\OpeningHours\ClosedDays;
use App\Support\OpeningHours\OpeningCalendar;
use App\Support\OpeningHours\OpeningState;
use App\Support\OpeningHours\WeeklyHours;
use App\Support\OpeningHours\WeeklyHoursCast;
use Database\Factories\VendorLocationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A shop of a vendor: pin, delivery circle and hours. The vendor changes it (KAN-317), staff only read.
 *
 * @property string $id
 * @property string $vendor_id
 * @property string $name
 * @property string $building_street
 * @property string $area
 * @property string $pincode
 * @property string|null $landmark
 * @property GeoPoint $location
 * @property string $contact_name
 * @property string $contact_phone +91XXXXXXXXXX
 * @property bool $switched_on
 * @property float|null $radius_km
 * @property int|null $delivery_minutes
 * @property WeeklyHours|null $opening_hours
 * @property string|null $created_by_name
 * @property int $version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, VendorLocationClosure> $currentClosures
 */
#[UseFactory(VendorLocationFactory::class)]
final class VendorLocation extends Model
{
    /** @use HasFactory<VendorLocationFactory> */
    use HasFactory, HasUlids;

    protected $table = 'partners.vendor_locations';

    protected $guarded = [];

    /** Same defaults as the table, so a new model has them before it is reloaded. */
    protected $attributes = ['switched_on' => false, 'version' => 1];

    protected function casts(): array
    {
        return [
            'location' => PostgisPoint::class,
            'switched_on' => 'boolean',
            'radius_km' => 'float',
            'delivery_minutes' => 'integer',
            'opening_hours' => WeeklyHoursCast::class,
            'version' => 'integer',
        ];
    }

    public function status(): VendorLocationStatus
    {
        return match (true) {
            $this->radius_km === null, $this->delivery_minutes === null, $this->opening_hours === null => VendorLocationStatus::Setup,
            $this->switched_on => VendorLocationStatus::Open,
            default => VendorLocationStatus::Closed,
        };
    }

    /**
     * Not in Setup, the same rule as status().
     *
     * @param  Builder<VendorLocation>  $query
     * @return Builder<VendorLocation>
     */
    public function scopeReady(Builder $query): Builder
    {
        return $query->whereNotNull('radius_km')->whereNotNull('delivery_minutes')->whereNotNull('opening_hours');
    }

    /**
     * Status open, the same rule as status().
     *
     * @param  Builder<VendorLocation>  $query
     * @return Builder<VendorLocation>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $this->scopeReady($query)->where('switched_on', true);
    }

    /**
     * Running and planned closed days, soonest first.
     *
     * @return HasMany<VendorLocationClosure, $this>
     */
    public function currentClosures(): HasMany
    {
        return $this->hasMany(VendorLocationClosure::class, 'location_id')
            ->where('ends_on', '>=', OpeningCalendar::today())
            ->orderBy('starts_on');
    }

    /** Inside the hours right now? Null without hours. Says nothing about the switch. */
    public function openingState(): ?OpeningState
    {
        if ($this->opening_hours === null) {
            return null;
        }

        $closed = $this->currentClosures->map(fn (VendorLocationClosure $closure): ClosedDays => new ClosedDays(
            $closure->name, $closure->starts_on->toDateString(), $closure->ends_on->toDateString()));

        return (new OpeningCalendar($this->opening_hours, array_values($closed->all())))->at(now());
    }
}
