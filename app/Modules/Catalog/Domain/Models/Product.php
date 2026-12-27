<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\LabelRole;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A master product, shared by all cities and sellers. What a customer picks and pays for is a pack size (variant).
 *
 * @property int $number
 * @property string $name
 * @property string|null $brand_id
 * @property bool $unbranded "No brand" was picked
 * @property string $category_id
 * @property string|null $tax_class_id
 * @property string|null $description
 * @property SoldAs $sold_as never changes
 * @property ProductStatus $status
 * @property Carbon $status_changed_at
 * @property string|null $status_changed_by_name
 * @property Carbon|null $no_prescription_at
 * @property string|null $no_prescription_by_id
 * @property string|null $no_prescription_by_name
 * @property LabelRole|null $label_role
 * @property string|null $label_maker name and address
 * @property string|null $label_care
 * @property string|null $label_importer
 * @property string|null $label_fssai
 * @property string|null $label_ingredients
 * @property string|null $label_nutrition
 * @property string|null $created_by_name
 * @property-read Brand|null $brand
 * @property-read Category $category
 * @property-read TaxClass|null $taxClass
 * @property-read Collection<int, ProductVariant> $variants
 * @property-read Collection<int, ProductAnswer> $answers
 * @property-read Collection<int, ProductImage> $images
 */
#[UseFactory(ProductFactory::class)]
final class Product extends CatalogRecord
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $table = 'catalog.products';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'number' => 'integer',
            'unbranded' => 'boolean',
            'sold_as' => SoldAs::class,
            'status' => ProductStatus::class,
            'status_changed_at' => 'datetime',
            'no_prescription_at' => 'datetime',
            'label_role' => LabelRole::class,
        ];
    }

    /** "PR-000482" */
    public function displayNumber(): string
    {
        return sprintf('PR-%06d', $this->number);
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<TaxClass, $this> */
    public function taxClass(): BelongsTo
    {
        return $this->belongsTo(TaxClass::class);
    }

    /** @return HasMany<ProductVariant, $this> in shop order */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position');
    }

    /** @return HasMany<ProductAnswer, $this> of the product and of its pack sizes */
    public function answers(): HasMany
    {
        return $this->hasMany(ProductAnswer::class);
    }

    /** @return HasMany<ProductImage, $this> the first one is the main image */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }
}
