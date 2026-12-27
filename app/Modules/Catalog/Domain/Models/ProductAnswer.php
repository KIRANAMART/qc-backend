<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * The answer to one attribute, for the product or for one of its pack sizes. Exactly one of the four fields is set.
 *
 * @property string $id
 * @property string $product_id
 * @property string|null $variant_id
 * @property string $attribute_id
 * @property string|null $value_id
 * @property float|null $number
 * @property bool|null $boolean
 * @property string|null $text
 */
final class ProductAnswer extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'catalog.product_answers';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['number' => 'float', 'boolean' => 'boolean'];
    }

    public function value(): string|float|bool|null
    {
        return $this->value_id ?? $this->number ?? $this->boolean ?? $this->text;
    }
}
