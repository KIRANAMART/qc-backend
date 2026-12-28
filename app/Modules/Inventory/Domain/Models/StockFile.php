<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A CSV file of a vendor with the stock of one location.
 *
 * @property string $id
 * @property int $number
 * @property string $vendor_id
 * @property string $location_id
 * @property string $location_name
 * @property StockFileStatus $status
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
 * @property Carbon|null $queued_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $worked_at
 * @property Carbon|null $cleaned_at
 * @property Carbon $created_at
 */
final class StockFile extends Model
{
    use HasUlids;

    /** In stock_movements.ref_type. */
    public const REF = 'stock_file';

    protected $table = 'inventory.stock_files';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'number' => 'integer', 'status' => StockFileStatus::class, 'columns' => 'array', 'rows' => 'integer', 'counts' => 'array', 'has_file' => 'boolean', 'has_error_file' => 'boolean',
            'checked_at' => 'datetime', 'started_at' => 'datetime', 'queued_at' => 'datetime', 'finished_at' => 'datetime', 'worked_at' => 'datetime', 'cleaned_at' => 'datetime',
        ];
    }

    /** SF-000012 */
    public function displayNumber(): string
    {
        return sprintf('SF-%06d', $this->number);
    }

    /** @return HasMany<StockFileRow, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(StockFileRow::class);
    }

    /** The file of the same vendor that is saved before this one. */
    public function waitsFor(): ?self
    {
        return $this->status !== StockFileStatus::Saving ? null : self::query()->where('vendor_id', $this->vendor_id)->where('status', StockFileStatus::Saving)
            ->whereRaw('(queued_at, number) < (?, ?)', [$this->queued_at, $this->number])->orderBy('queued_at')->orderBy('number')->first();
    }
}
