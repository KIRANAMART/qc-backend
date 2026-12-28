<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Inventory\Domain\Enums\MovementType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A line of the ledger. The database refuses to change or delete one.
 *
 * @property string $id
 * @property int $seq the order things happened in
 * @property string $stock_item_id
 * @property string|null $store_id null = at a vendor's own location
 * @property string|null $location_id
 * @property string $city_id
 * @property string|null $vendor_id
 * @property string $pack_size_id
 * @property string $product_id
 * @property MovementType $type
 * @property int $quantity below 0 = went out
 * @property int $balance_after on hand after it
 * @property string $ref_type
 * @property string $ref_id
 * @property string $ref_number
 * @property string|null $actor_id null = the system
 * @property string|null $actor_name
 * @property string|null $approved_by_name
 * @property string|null $note
 * @property string|null $batch_id null = older than batches
 * @property string|null $batch_number
 * @property Carbon $created_at
 */
final class StockMovement extends Model implements BelongsToCityOrStore
{
    use HasUlids;

    public const UPDATED_AT = null;

    protected $table = 'inventory.stock_movements';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['seq' => 'integer', 'type' => MovementType::class, 'quantity' => 'integer', 'balance_after' => 'integer', 'created_at' => 'datetime'];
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
