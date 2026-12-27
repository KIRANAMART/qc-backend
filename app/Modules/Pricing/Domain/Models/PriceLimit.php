<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * How far below the MRP vendors may go.
 *
 * @property string $id
 * @property string|null $category_id null = the default
 * @property int $max_discount_percent
 * @property int $version
 * @property string|null $updated_by_id
 * @property string|null $updated_by_name
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class PriceLimit extends Model
{
    use HasUlids;

    protected $table = 'pricing.price_limits';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['max_discount_percent' => 'integer', 'version' => 'integer'];
    }
}
