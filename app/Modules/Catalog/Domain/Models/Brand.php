<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\PriceRule;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;

/**
 * A brand, shared by all cities and vendors.
 *
 * @property string $name
 * @property PriceRule $price_rule
 * @property int|null $max_discount_percent only for the rule max_discount
 * @property CatalogStatus $status
 * @property string|null $image_id the logo
 * @property Carbon|null $registered_at set = the brand owner is confirmed
 * @property string|null $registered_by_id
 * @property string|null $registered_by_name
 */
#[UseFactory(BrandFactory::class)]
final class Brand extends CatalogRecord
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    protected $table = 'catalog.brands';

    protected $fillable = ['name', 'price_rule', 'max_discount_percent', 'status', 'image_id'];

    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'price_rule' => PriceRule::class,
            'max_discount_percent' => 'integer',
            'status' => CatalogStatus::class,
            'registered_at' => 'datetime',
        ];
    }
}
