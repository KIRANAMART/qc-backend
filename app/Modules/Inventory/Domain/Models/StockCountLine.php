<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $count_id
 * @property string $store_id
 * @property int $position
 * @property string $pack_size_id
 * @property string $product_id
 * @property int|null $counted null = not yet, 0 is a count
 * @property int|null $expected on hand when it was counted
 * @property string|null $counted_by_id
 * @property string|null $counted_by_name
 * @property Carbon|null $counted_at
 * @property int|null $piece_value_paise
 * @property bool $recount
 * @property bool $open
 */
final class StockCountLine extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'inventory.stock_count_lines';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'counted' => 'integer',
            'expected' => 'integer',
            'counted_at' => 'datetime',
            'piece_value_paise' => 'integer',
            'recount' => 'boolean',
            'open' => 'boolean',
        ];
    }

    /** Below 0 = pieces are missing. 0 when it was not counted. */
    public function difference(): int
    {
        return ($this->counted ?? 0) - ($this->expected ?? 0);
    }

    public function differencePaise(): ?int
    {
        return $this->piece_value_paise === null ? null : $this->difference() * $this->piece_value_paise;
    }

    public function isLargeDifference(): bool
    {
        $pieces = abs($this->difference());

        return $pieces > 0 && ($pieces * 100 >= (int) $this->expected * (int) config('inventory.counts.large_percent')
            || abs((int) $this->differencePaise()) >= (int) config('inventory.counts.large_paise'));
    }

    /** The stock would go below what is reserved, so the count can't be approved with this line. */
    public function isBlockedBy(StockItem $item): bool
    {
        return $this->difference() < 0 && $item->on_hand + $this->difference() < $item->reserved;
    }
}
