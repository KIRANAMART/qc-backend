<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use Database\Factories\StockItemFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One pack size in one of our stores. on_hand and reserved are written only by Application\Stock\ChangeStock.
 *
 * @property string $id
 * @property string $store_id
 * @property string $city_id
 * @property string|null $vendor_id null = our own goods
 * @property string $pack_size_id
 * @property string $product_id
 * @property int $on_hand pieces in the store, the sum of all movements
 * @property int $reserved of these, promised to orders or waiting for the approval of an adjustment
 * @property int|null $reorder_level
 * @property bool $kept
 * @property int $version of the reorder level
 * @property string|null $level_changed_by_name
 * @property Carbon|null $stock_changed_at
 */
#[UseFactory(StockItemFactory::class)]
final class StockItem extends Model implements BelongsToCityOrStore
{
    /** @use HasFactory<StockItemFactory> */
    use HasFactory, HasUlids;

    protected $table = 'inventory.stock_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'on_hand' => 'integer',
            'reserved' => 'integer',
            'reorder_level' => 'integer',
            'kept' => 'boolean',
            'version' => 'integer',
            'stock_changed_at' => 'datetime',
        ];
    }

    /** Only this is sold and shown to customers. */
    public function available(): int
    {
        return $this->on_hand - $this->reserved;
    }

    /**
     * Our own goods. Those of vendors have their own screens (KAN-502).
     *
     * @return Builder<self>
     */
    public static function ours(): Builder
    {
        return self::query()->whereNull('vendor_id');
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
