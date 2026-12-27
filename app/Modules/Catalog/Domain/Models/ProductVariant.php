<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\PackUnit;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A pack size. Once saved it can be hidden, not removed, because stock and orders point to it.
 *
 * @property string $id
 * @property string $product_id
 * @property int $position
 * @property float $size
 * @property PackUnit $unit
 * @property int|null $mrp_paise including GST; for loose items the highest price allowed
 * @property string $sku never changes, shelf labels use it
 * @property string|null $barcode
 * @property CatalogStatus $status
 * @property-read Product $product
 */
final class ProductVariant extends Model
{
    use HasUlids, SoftDeletes;

    protected $table = 'catalog.product_variants';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'size' => 'float',
            'unit' => PackUnit::class,
            'mrp_paise' => 'integer',
            'status' => CatalogStatus::class,
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** "500 ml", "1.5 l" */
    public function label(): string
    {
        return $this->size.' '.$this->unit->value;
    }
}
