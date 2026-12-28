<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Inventory\Domain\Enums\AdjustmentReason;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Enums\ValueBasis;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pieces that staff took out or added by hand, with the reason.
 *
 * @property string $id
 * @property int $number
 * @property string $stock_item_id
 * @property string|null $batch_id null = the batch that is sold first
 * @property string $store_id
 * @property string $city_id
 * @property string $pack_size_id
 * @property string $product_id
 * @property AdjustmentReason $reason
 * @property int $quantity below 0 = taken out
 * @property int|null $piece_value_paise
 * @property ValueBasis|null $value_basis
 * @property string|null $note
 * @property AdjustmentStatus $status
 * @property string $idempotency_key
 * @property string $created_by_id
 * @property string $created_by_name
 * @property string|null $decided_by_id
 * @property string|null $decided_by_name
 * @property Carbon|null $decided_at
 * @property string|null $decision_note
 * @property string|null $reversed_by_id
 * @property string|null $reversed_by_name
 * @property Carbon|null $reversed_at
 * @property Carbon $created_at
 */
final class StockAdjustment extends Model implements BelongsToCityOrStore
{
    use HasUlids;

    /** For the ledger. */
    public const REF = 'adjustment';

    protected $table = 'inventory.stock_adjustments';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'reason' => AdjustmentReason::class,
            'quantity' => 'integer',
            'piece_value_paise' => 'integer',
            'value_basis' => ValueBasis::class,
            'status' => AdjustmentStatus::class,
            'decided_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    public function displayNumber(): string
    {
        return sprintf('AD-%06d', $this->number);
    }

    /** Never below 0; null when nobody knew the value of a piece. */
    public function valuePaise(): ?int
    {
        return $this->piece_value_paise === null ? null : abs($this->quantity) * $this->piece_value_paise;
    }

    /** Pieces it keeps off sale while it waits. */
    public function heldPieces(): int
    {
        return $this->status === AdjustmentStatus::Waiting ? max(0, -$this->quantity) : 0;
    }

    public function staffScopeCityId(): string
    {
        return $this->city_id;
    }

    public function staffScopeStoreId(): string
    {
        return $this->store_id;
    }
}
