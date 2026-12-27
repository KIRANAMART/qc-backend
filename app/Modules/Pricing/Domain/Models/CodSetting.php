<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Cash on delivery in a city. The row without a city is the default.
 *
 * @property string $id
 * @property string|null $city_id
 * @property bool $enabled
 * @property int $max_order_paise the most to pay in cash, with fees and after a coupon
 * @property int $version
 * @property string|null $updated_by_id
 * @property string|null $updated_by_name null = the system
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class CodSetting extends Model
{
    use HasUlids;

    protected $table = 'pricing.cod_settings';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'max_order_paise' => 'integer', 'version' => 'integer'];
    }

    /** @return array{enabled: bool, max_order_paise: int} */
    public function values(): array
    {
        return ['enabled' => $this->enabled, 'max_order_paise' => $this->max_order_paise];
    }
}
