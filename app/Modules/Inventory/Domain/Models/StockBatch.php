<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Inventory\Domain\IndianDay;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * Pieces of one stock item that came together: the same number, best before date, MRP and cost. The pieces of all batches are
 * always on_hand of the stock item.
 *
 * @property string $id
 * @property int $seq
 * @property string $stock_item_id
 * @property string|null $store_id null = at a vendor's own location
 * @property string $city_id
 * @property string $pack_size_id
 * @property string $product_id
 * @property string|null $batch_number
 * @property string|null $expires_on Y-m-d
 * @property string|null $sell_until Y-m-d
 * @property int|null $mrp_paise
 * @property int|null $cost_paise with GST
 * @property string $received_on Y-m-d
 * @property string|null $receipt_id
 * @property string|null $supplier_name
 * @property int $pieces
 * @property int $blocked
 * @property int $version
 */
final class StockBatch extends Model implements BelongsToCityOrStore
{
    use HasUlids;

    protected $table = 'inventory.stock_batches';

    protected $guarded = [];

    protected $attributes = ['pieces' => 0, 'blocked' => 0, 'version' => 1];

    protected function casts(): array
    {
        return ['seq' => 'integer', 'mrp_paise' => 'integer', 'cost_paise' => 'integer', 'pieces' => 'integer', 'blocked' => 'integer', 'version' => 'integer'];
    }

    /** Pieces that may be packed. */
    public function free(): int
    {
        return $this->pieces - $this->blocked;
    }

    public function isPastSelling(): bool
    {
        return $this->sell_until !== null && $this->sell_until < IndianDay::today();
    }

    /**
     * First expired, first out: the earliest last day to sell, then what came first. Without a date last.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public static function firstOut(Builder $query): Builder
    {
        return $query->orderByRaw('sell_until NULLS LAST')->orderBy('received_on')->orderBy('seq');
    }

    public function staffScopeCityId(): string
    {
        return $this->city_id;
    }

    public function staffScopeStoreId(): ?string
    {
        return $this->store_id;
    }
}
