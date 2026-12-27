<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\FileJobKind;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One import or export of products as a CSV file.
 *
 * @property string $id
 * @property int $number
 * @property FileJobKind $kind
 * @property FileJobStatus $status
 * @property string $file_name
 * @property array<string, mixed> $options
 * @property list<string> $columns
 * @property list<string> $ignored_columns
 * @property int $rows
 * @property array<string, int>|null $counts
 * @property string|null $problem
 * @property bool $has_file
 * @property bool $has_error_file
 * @property string $created_by_id
 * @property string $created_by_name
 * @property Carbon|null $checked_at
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $worked_at
 * @property Carbon|null $cleaned_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class FileJob extends Model
{
    use HasUlids;

    protected $table = 'catalog.file_jobs';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'kind' => FileJobKind::class,
            'status' => FileJobStatus::class,
            'options' => 'array',
            'columns' => 'array',
            'ignored_columns' => 'array',
            'rows' => 'integer',
            'counts' => 'array',
            'has_file' => 'boolean',
            'has_error_file' => 'boolean',
            'checked_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'worked_at' => 'datetime',
            'cleaned_at' => 'datetime',
        ];
    }

    /** "IM-000031" or "EX-000032" */
    public function displayNumber(): string
    {
        return sprintf('%s-%06d', $this->kind->prefix(), $this->number);
    }

    /** May the import change products that are in the catalog already? */
    public function mayChange(): bool
    {
        return ($this->options['mode'] ?? null) === 'add_and_change';
    }

    /** @return HasMany<ImportProduct, $this> in the order of the file */
    public function products(): HasMany
    {
        return $this->hasMany(ImportProduct::class)->orderBy('position');
    }

    /** @return HasMany<ImportProblem, $this> in the order of the file */
    public function problems(): HasMany
    {
        return $this->hasMany(ImportProblem::class)->orderBy('line')->orderBy('id');
    }

    /** By id or by the number staff see. */
    public static function byKey(FileJobKind $kind, string $key): self
    {
        return self::query()->where('kind', $kind)
            ->when(strlen($key) === 26, fn (Builder $query) => $query->where('id', strtolower($key)), fn (Builder $query) => $query->where('number', (int) substr($key, 3)))
            ->firstOrFail();
    }
}
