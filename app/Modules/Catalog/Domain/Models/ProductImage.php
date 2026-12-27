<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An image of the library on a product.
 *
 * @property string $id
 * @property string $product_id
 * @property string $image_id
 * @property string|null $variant_id shown only for this pack size; null = all
 * @property int $position
 * @property-read Image $image
 */
final class ProductImage extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'catalog.product_images';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    /** @return BelongsTo<Image, $this> */
    public function image(): BelongsTo
    {
        return $this->belongsTo(Image::class);
    }
}
