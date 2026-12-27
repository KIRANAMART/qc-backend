<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * What is wrong with one cell of an import file.
 *
 * @property string $id
 * @property string $import_product_id
 * @property string $file_job_id
 * @property 'file'|'check'|'import' $stage
 * @property int $line
 * @property string $column
 * @property string $value
 * @property string $message
 */
final class ImportProblem extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'catalog.import_problems';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['line' => 'integer'];
    }
}
