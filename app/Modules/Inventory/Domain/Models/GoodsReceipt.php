<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One delivery of a purchase order, counted at the door of the store.
 *
 * @property string $id
 * @property int $number
 * @property string $order_id
 * @property string $supplier_id
 * @property string $store_id
 * @property string $city_id
 * @property ReceiptStatus $status
 * @property string|null $invoice_number
 * @property string|null $invoice_date Y-m-d
 * @property int|null $invoice_total_paise
 * @property int|null $value_paise
 * @property bool|null $rest_comes_later
 * @property string $started_by_id
 * @property string $started_by_name
 * @property string|null $ended_by_name
 * @property Carbon|null $ended_at
 * @property Carbon $created_at
 * @property-read PurchaseOrder $order
 * @property-read Supplier $supplier
 */
final class GoodsReceipt extends Model implements BelongsToCityOrStore
{
    use HasUlids;

    /** For the ledger. */
    public const REF = 'receipt';

    protected $table = 'inventory.goods_receipts';

    protected $guarded = [];

    protected $attributes = ['status' => 'counting'];

    protected function casts(): array
    {
        return [
            'number' => 'integer', 'status' => ReceiptStatus::class, 'invoice_total_paise' => 'integer', 'value_paise' => 'integer',
            'rest_comes_later' => 'boolean', 'ended_at' => 'datetime',
        ];
    }

    public function displayNumber(): string
    {
        return sprintf('GR-%06d', $this->number);
    }

    /** @return BelongsTo<PurchaseOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return HasMany<GoodsReceiptLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(GoodsReceiptLine::class, 'receipt_id')->orderBy('position');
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
