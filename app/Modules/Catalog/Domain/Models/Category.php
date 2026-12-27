<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Partners\Contracts\ProductGroup;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * One category of the shared tree. Level, path and visibility come from Application\Categories\CategoryTree.
 *
 * @property string|null $parent_id null = main category
 * @property string $name
 * @property string $slug never changes and is never reused
 * @property ProductGroup|null $product_group main categories only; everything below follows it
 * @property CatalogStatus $status
 * @property bool|null $food main categories only: what is inside is food; everything below follows it
 * @property string|null $image_id
 * @property int $position among the categories with the same parent
 */
#[UseFactory(CategoryFactory::class)]
final class Category extends CatalogRecord
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $table = 'catalog.categories';

    protected $fillable = ['parent_id', 'name', 'slug', 'product_group', 'food', 'status', 'image_id'];

    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'product_group' => ProductGroup::class,
            'status' => CatalogStatus::class,
            'food' => 'boolean',
            'position' => 'integer',
        ];
    }
}
