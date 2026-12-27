<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use App\Modules\Pricing\Domain\Enums\PriceOrigin;
use Database\Factories\StorePriceFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The price of a pack size in one of our stores. Written only by Application\Prices\WriteStorePrices.
 *
 * @property string $id
 * @property string $store_id
 * @property string $pack_size_id
 * @property string $product_id
 * @property int|null $price_paise null = not on sale there
 * @property PriceOrigin|null $origin
 * @property string|null $rule_id
 * @property int|null $cost_paise staff only
 * @property int|null $mrp_paise
 * @property int|null $old_mrp_paise
 * @property Carbon|null $started_at
 * @property string|null $updated_by_id
 * @property string|null $updated_by_name
 * @property int $version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UseFactory(StorePriceFactory::class)]
final class StorePrice extends Model
{
    /** @use HasFactory<StorePriceFactory> */
    use HasFactory, HasUlids;

    protected $table = 'pricing.store_prices';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price_paise' => 'integer',
            'origin' => PriceOrigin::class,
            'cost_paise' => 'integer',
            'mrp_paise' => 'integer',
            'old_mrp_paise' => 'integer',
            'started_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function isBelowCost(): bool
    {
        return $this->price_paise !== null && $this->cost_paise !== null && $this->price_paise < $this->cost_paise;
    }
}
