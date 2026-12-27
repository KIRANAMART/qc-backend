<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * One value of a choice, or one unit of a measure.
 *
 * @property string $id
 * @property string $attribute_id
 * @property string|null $code fixed key of a built in value, e.g. veg, frozen, in
 * @property string $label
 * @property int $position
 */
final class AttributeValue extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'catalog.attribute_values';

    protected $fillable = ['attribute_id', 'label', 'position'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }
}
