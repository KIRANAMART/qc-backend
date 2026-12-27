<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A CSV file that changes many prices.
 *
 * @property string $id
 * @property int $number
 * @property PriceFileStatus $status
 * @property string $file_name
 * @property list<string> $columns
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
final class PriceFile extends Model
{
    use HasUlids;

    protected $table = 'pricing.price_files';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'number' => 'integer', 'status' => PriceFileStatus::class, 'columns' => 'array', 'rows' => 'integer', 'counts' => 'array', 'has_file' => 'boolean', 'has_error_file' => 'boolean',
            'checked_at' => 'datetime', 'started_at' => 'datetime', 'finished_at' => 'datetime', 'worked_at' => 'datetime', 'cleaned_at' => 'datetime',
        ];
    }

    /** PF-000031 */
    public function displayNumber(): string
    {
        return sprintf('PF-%06d', $this->number);
    }

    /** @return HasMany<PriceFileRow, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(PriceFileRow::class);
    }
}
