<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Whole days on which a store takes no orders (holiday, stock audit). Past ones stay in the table.
 *
 * @property string $id
 * @property string $store_id
 * @property string $name shown to customers
 * @property Carbon $starts_on first Indian day
 * @property Carbon $ends_on last Indian day, included
 * @property int $version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class StoreClosure extends Model
{
    use HasUlids;

    protected $table = 'stores.store_closures';

    protected $guarded = [];

    /** Same default as the table, so a new model has it before it is reloaded. */
    protected $attributes = ['version' => 1];

    protected function casts(): array
    {
        return ['starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d', 'version' => 'integer'];
    }
}
