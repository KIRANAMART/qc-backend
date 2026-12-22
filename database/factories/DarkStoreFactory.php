<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Stores\Domain\Enums\StoreCloseReason;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Enums\StoreType;
use App\Modules\Stores\Domain\GeoPoint;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\ServiceArea;
use App\Modules\Stores\Domain\Models\StoreStatusChange;
use App\Modules\Stores\Domain\Models\StoreTimings;
use App\Modules\Stores\Domain\OpeningHours\DayHours;
use App\Modules\Stores\Domain\OpeningHours\WeeklyHours;
use App\Modules\Stores\Domain\ServiceAreaShape;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DarkStore>
 */
final class DarkStoreFactory extends Factory
{
    protected $model = DarkStore::class;

    /** @var array<string, int> last number given per city: count(2) makes both stores before it saves the first */
    private static array $numbers = [];

    public function definition(): array
    {
        return [
            'city_id' => City::factory(),
            'number' => fn (array $attributes): int => self::nextNumber((string) $attributes['city_id']),
            'code' => fn (array $attributes): string => sprintf('%s-%02d', City::query()->findOrFail($attributes['city_id'])->code, $attributes['number']),
            'name' => 'Store '.fake()->unique()->lexify('??????'),
            'type' => StoreType::Company,
            'building_street' => '22, 100 Feet Road',
            'area' => 'Indiranagar',
            'pincode' => '560038',
            'location' => new GeoPoint(12.9719, 77.6412),
            'contact_name' => 'Rahul Nair',
            'contact_phone' => '+919800000001',
            'contact_email' => 'blr01@kiranamart.test',
            'status' => StoreStatus::Setup,
        ];
    }

    public function open(): self
    {
        return $this->state(['status' => StoreStatus::Open]);
    }

    public function closed(StoreCloseReason $reason = StoreCloseReason::BadWeather, string $by = 'Ravi Kumar'): self
    {
        return $this->state(['status' => StoreStatus::Closed])->afterCreating(function (DarkStore $store) use ($reason, $by): void {
            StoreStatusChange::query()->create([
                'store_id' => $store->id, 'from_status' => StoreStatus::Open, 'to_status' => StoreStatus::Closed,
                'reason' => $reason, 'changed_by_name' => $by, 'changed_at' => now(),
            ]);
        });
    }

    /** With a saved circle around the store. */
    public function servingWithin(float $radiusKm): self
    {
        return $this->afterCreating(function (DarkStore $store) use ($radiusKm): void {
            (new ServiceArea(['store_id' => $store->id]))
                ->use(ServiceAreaShape::circle($store->location, $radiusKm), $store->location)
                ->save();
        });
    }

    /** With the same opening hours every day; default 06:00 to midnight. */
    public function openDaily(string $from = '06:00', string $to = '00:00'): self
    {
        return $this->afterCreating(function (DarkStore $store) use ($from, $to): void {
            StoreTimings::query()->create(['store_id' => $store->id,
                'week' => WeeklyHours::everyDay(new DayHours(DayHours::minutes($from), DayHours::minutes($to) ?: DayHours::DAY))]);
        });
    }

    private static function nextNumber(string $cityId): int
    {
        $saved = (int) DarkStore::query()->where('city_id', $cityId)->max('number');

        return self::$numbers[$cityId] = 1 + max($saved, self::$numbers[$cityId] ?? 0);
    }
}
