<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use App\Modules\Pricing\Domain\Enums\PriceSource;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One line of the price history. The database refuses to change or delete it.
 *
 * @property string $id
 * @property string|null $store_id
 * @property string|null $listing_id
 * @property string|null $vendor_id
 * @property string|null $location_id
 * @property string|null $city_id
 * @property string $product_id
 * @property string $pack_size_id
 * @property int|null $old_price_paise null = the first price
 * @property int $new_price_paise
 * @property int $mrp_paise
 * @property PriceSource $source
 * @property string|null $actor_id
 * @property string|null $actor_name null = the system
 * @property string|null $rule_id
 * @property string|null $rule_name
 * @property string|null $price_file_id
 * @property string|null $note
 * @property Carbon $changed_at
 */
final class PriceChange extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'pricing.price_history';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['old_price_paise' => 'integer', 'new_price_paise' => 'integer', 'mrp_paise' => 'integer', 'source' => PriceSource::class, 'changed_at' => 'datetime'];
    }
}
