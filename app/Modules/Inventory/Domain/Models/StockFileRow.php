<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Inventory\Domain\Enums\StockFileRowStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * One line of a stock file.
 *
 * @property int $id
 * @property string $stock_file_id
 * @property int $line
 * @property array<string, string> $cells
 * @property StockFileRowStatus $status
 * @property string|null $problem_column
 * @property string|null $problem
 * @property string|null $listing_id
 * @property int|null $old_on_hand null = never counted
 * @property int|null $new_on_hand null = stays
 * @property bool|null $sold_out null = stays
 * @property bool $changes_low_at
 * @property int|null $low_at
 * @property int|null $to_sell
 * @property string|null $look_again
 */
final class StockFileRow extends Model
{
    public $timestamps = false;

    protected $table = 'inventory.stock_file_rows';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'line' => 'integer', 'cells' => 'array', 'status' => StockFileRowStatus::class, 'old_on_hand' => 'integer', 'new_on_hand' => 'integer',
            'sold_out' => 'boolean', 'changes_low_at' => 'boolean', 'low_at' => 'integer', 'to_sell' => 'integer',
        ];
    }
}
