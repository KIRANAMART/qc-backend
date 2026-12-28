<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Inventory\Domain\Enums\RefuseReason;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $receipt_id
 * @property string $order_line_id
 * @property int $position
 * @property string $pack_size_id
 * @property string $product_id
 * @property int $expected
 * @property int|null $came null = not counted
 * @property int $refused
 * @property RefuseReason|null $refuse_reason
 * @property list<array{pieces: int, batch_number: string|null, expires_on: string|null, mrp_paise: int|null}> $batches
 * @property string|null $counted_by_name
 * @property Carbon|null $counted_at
 * @property-read PurchaseOrderLine $orderLine
 */
final class GoodsReceiptLine extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'inventory.goods_receipt_lines';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'position' => 'integer', 'expected' => 'integer', 'came' => 'integer', 'refused' => 'integer',
            'refuse_reason' => RefuseReason::class, 'batches' => 'array', 'counted_at' => 'datetime',
        ];
    }

    public function kept(): int
    {
        return (int) $this->came - $this->refused;
    }

    /** @return BelongsTo<PurchaseOrderLine, $this> */
    public function orderLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderLine::class);
    }
}
