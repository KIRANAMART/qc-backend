<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Models;

use App\Support\Geo\GeoPoint;
use App\Support\Geo\PostgisPoint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Someone who wants one SMS when we deliver to a place. Once per mobile and pincode.
 *
 * @property string $id
 * @property string $phone
 * @property string $pincode
 * @property string $area
 * @property string|null $city
 * @property GeoPoint $location
 * @property string|null $city_id
 * @property string $consent_text
 * @property Carbon $requested_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class ServiceRequest extends Model
{
    use HasUlids, MassPrunable;

    public const KEEP_MONTHS = 12;

    protected $table = 'stores.service_requests';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['location' => PostgisPoint::class, 'requested_at' => 'datetime'];
    }

    /**
     * `php artisan model:prune` (daily, routes/console.php) removes numbers after 12 months.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('requested_at', '<', now()->subMonths(self::KEEP_MONTHS));
    }
}
