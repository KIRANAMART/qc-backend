<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Models;

use App\Modules\Stores\Domain\Casts\WeeklyHoursCast;
use App\Modules\Stores\Domain\OpeningHours\WeeklyHours;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Opening hours of a store, all seven days in one row.
 *
 * @property string $store_id
 * @property WeeklyHours $week
 * @property string|null $updated_by_id
 * @property string|null $updated_by_name
 * @property int $version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class StoreTimings extends Model
{
    protected $table = 'stores.store_timings';

    protected $primaryKey = 'store_id';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['week' => WeeklyHoursCast::class, 'version' => 'integer'];
    }
}
