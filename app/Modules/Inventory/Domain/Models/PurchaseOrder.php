<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\IndianDay;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Goods we order from one supplier for one store.
 *
 * @property string $id
 * @property int $number
 * @property string $supplier_id
 * @property string $store_id
 * @property string $city_id
 * @property PurchaseOrderStatus $status
 * @property string $expected_on Y-m-d
 * @property string|null $note
 * @property int $goods_paise
 * @property int $gst_paise
 * @property Carbon|null $approval_asked_at
 * @property string|null $approval_asked_by_name
 * @property string|null $sent_back_reason
 * @property string|null $approved_by_name
 * @property Carbon|null $sent_at
 * @property string|null $sent_by_name
 * @property string|null $sent_to_email
 * @property Carbon|null $ended_at
 * @property string|null $ended_by_name
 * @property string|null $end_reason
 * @property string $idempotency_key
 * @property string $created_by_id
 * @property string $created_by_name
 * @property int $version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Supplier $supplier
 */
final class PurchaseOrder extends Model implements BelongsToCityOrStore
{
    use HasUlids;

    protected $table = 'inventory.purchase_orders';

    protected $guarded = [];

    protected $attributes = ['status' => 'draft', 'goods_paise' => 0, 'gst_paise' => 0, 'version' => 1];

    protected function casts(): array
    {
        return [
            'number' => 'integer', 'status' => PurchaseOrderStatus::class, 'goods_paise' => 'integer', 'gst_paise' => 'integer', 'version' => 'integer',
            'approval_asked_at' => 'datetime', 'sent_at' => 'datetime', 'ended_at' => 'datetime',
        ];
    }

    public function displayNumber(): string
    {
        return sprintf('PO-%06d', $this->number);
    }

    public function totalPaise(): int
    {
        return $this->goods_paise + $this->gst_paise;
    }

    public function isLate(): bool
    {
        return $this->status->isOnTheWay() && $this->expected_on < IndianDay::today();
    }

    /** Worth so much that somebody with the permission to approve has to send it. */
    public function needsApproval(): bool
    {
        return $this->totalPaise() > (int) config('inventory.purchase_orders.approval_above_paise');
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return HasMany<PurchaseOrderLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class, 'order_id')->orderBy('position');
    }

    /** @return HasMany<PurchaseOrderEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(PurchaseOrderEvent::class, 'order_id')->orderBy('created_at')->orderBy('id');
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
