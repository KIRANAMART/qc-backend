<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\ImportAction;
use App\Modules\Catalog\Domain\Enums\ImportProductStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One product of an import file: its lines, and what became of them.
 *
 * @property string $id
 * @property string $file_job_id
 * @property int $position
 * @property list<array{line: int, cells: array<string, string>}> $rows
 * @property int $row_count
 * @property int $first_line
 * @property string $name
 * @property ImportProductStatus $status
 * @property ImportAction|null $action
 * @property bool $draft
 * @property list<string> $missing
 * @property list<string> $changed_columns
 * @property int $lower_mrps
 * @property string|null $product_id
 * @property int|null $product_version when it was checked
 * @property-read Collection<int, ImportProblem> $problems
 */
final class ImportProduct extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'catalog.import_products';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'rows' => 'array',
            'row_count' => 'integer',
            'first_line' => 'integer',
            'status' => ImportProductStatus::class,
            'action' => ImportAction::class,
            'draft' => 'boolean',
            'missing' => 'array',
            'changed_columns' => 'array',
            'lower_mrps' => 'integer',
            'product_version' => 'integer',
        ];
    }

    /** @return HasMany<ImportProblem, $this> */
    public function problems(): HasMany
    {
        return $this->hasMany(ImportProblem::class)->orderBy('line')->orderBy('id');
    }
}
