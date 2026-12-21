<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Stores\Domain\Enums\CityStatus;
use App\Modules\Stores\Domain\Enums\IndianState;
use Database\Factories\CityFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A city KiranaMart sells in or will launch in. Never deleted in Release 1.
 *
 * @property string $id
 * @property string $name
 * @property IndianState $state
 * @property string $code three capital letters, part of the store codes (BLR-01)
 * @property CityStatus $status
 * @property Carbon|null $expected_launch_on
 * @property float $latitude map centre
 * @property float $longitude map centre
 * @property int $version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UseFactory(CityFactory::class)]
final class City extends Model implements BelongsToCityOrStore
{
    /** @use HasFactory<CityFactory> */
    use HasFactory, HasUlids;

    protected $table = 'stores.cities';

    protected $fillable = ['name', 'state', 'code', 'status', 'expected_launch_on', 'latitude', 'longitude'];

    /** Same defaults as the table, so a new model has them before it is reloaded. */
    protected $attributes = ['status' => 'coming_soon', 'version' => 1];

    protected function casts(): array
    {
        return [
            'state' => IndianState::class,
            'status' => CityStatus::class,
            'expected_launch_on' => 'date:Y-m-d',
            'latitude' => 'float',
            'longitude' => 'float',
            'version' => 'integer',
        ];
    }

    public function staffScopeCityId(): string
    {
        return $this->id;
    }

    public function staffScopeStoreId(): ?string
    {
        return null;
    }
}
