<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * What all catalog masters share: a version against two people overwriting each other, who changed it
 * last, and soft delete. Saved only through Application\Shared\SaveRecord.
 *
 * @property string $id
 * @property int $version
 * @property string|null $updated_by_id staff user, null for commands and seeds
 * @property string|null $updated_by_name
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 */
abstract class CatalogRecord extends Model
{
    use HasUlids, SoftDeletes;

    /** Same default as the tables, so a new model has it before it is reloaded. */
    protected $attributes = ['version' => 1];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }
}
