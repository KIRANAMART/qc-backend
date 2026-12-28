<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * New goods a vendor put on its shelf.
 *
 * @property string $id
 * @property string $stock_item_id
 * @property string $vendor_id
 * @property string $listing_id
 * @property int $pieces
 * @property bool $sold_again
 * @property string $idempotency_key
 * @property string $created_by_id
 * @property string $created_by_name
 * @property Carbon|null $undone_at
 * @property Carbon $created_at
 */
final class VendorGoods extends Model
{
    use HasUlids;

    /** In stock_movements.ref_type. */
    public const REF = 'vendor_goods';

    protected $table = 'inventory.vendor_goods';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['pieces' => 'integer', 'sold_again' => 'boolean', 'undone_at' => 'datetime'];
    }
}
