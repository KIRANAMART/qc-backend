<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Enums\AttributeUse;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use Database\Factories\AttributeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Something a product is described with: five built in ones, the rest made by staff.
 *
 * @property string $code made from the name once, never changes and is never reused
 * @property string $name
 * @property AttributeType $type
 * @property AttributeOwner $belongs_to
 * @property AttributeUse $used_in
 * @property bool $built_in
 * @property bool $required
 * @property CatalogStatus $status
 * @property string|null $unit
 * @property int|null $min_value
 * @property int|null $max_value
 * @property-read Collection<int, AttributeValue> $values
 * @property-read Collection<int, Category> $categories
 */
#[UseFactory(AttributeFactory::class)]
final class Attribute extends CatalogRecord
{
    /** @use HasFactory<AttributeFactory> */
    use HasFactory;

    protected $table = 'catalog.attributes';

    protected $fillable = ['name', 'type', 'belongs_to', 'used_in', 'required', 'status'];

    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'type' => AttributeType::class,
            'belongs_to' => AttributeOwner::class,
            'used_in' => AttributeUse::class,
            'built_in' => 'boolean',
            'required' => 'boolean',
            'status' => CatalogStatus::class,
            'min_value' => 'integer',
            'max_value' => 'integer',
        ];
    }

    /** @return HasMany<AttributeValue, $this> */
    public function values(): HasMany
    {
        return $this->hasMany(AttributeValue::class)->orderBy('position');
    }

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'catalog.attribute_categories')->orderBy('position');
    }

    /** An answer as people read it: "Chilled", "180 days", "Yes". Needs the values loaded. */
    public function describe(ProductAnswer $answer): string
    {
        return match (true) {
            $answer->value_id !== null => $this->values->firstWhere('id', $answer->value_id)->label ?? '',
            $answer->number !== null => trim("{$answer->number} {$this->unit}"),
            $answer->boolean !== null => $answer->boolean ? 'Yes' : 'No',
            default => (string) $answer->text,
        };
    }
}
